#!/bin/sh
set -eu

APP_DIR=/var/www/html
BOOTSTRAP=/usr/local/lib/ranksystem/bootstrap.php
BOT_SUPERVISOR=/usr/local/bin/ranksystem-bot-supervisor

cd "$APP_DIR"

php "$BOOTSTRAP"

if [ "$#" -gt 0 ] && [ "$1" != "start" ]; then
    exec "$@"
fi

for dir in logs avatars update; do
    mkdir -p "$APP_DIR/$dir"
    chown www-data:www-data "$APP_DIR/$dir" 2>/dev/null || true
done

FPM_PID=
NGINX_PID=
WATCHDOG_PID=

shutdown() {
    exit_code="${1:-0}"

    trap - TERM INT

    if [ -n "$WATCHDOG_PID" ] && kill -0 "$WATCHDOG_PID" 2>/dev/null; then
        kill -TERM "$WATCHDOG_PID" 2>/dev/null || true
        wait "$WATCHDOG_PID" 2>/dev/null || true
    fi

    if [ -n "$NGINX_PID" ] && kill -0 "$NGINX_PID" 2>/dev/null; then
        kill -TERM "$NGINX_PID" 2>/dev/null || true
        wait "$NGINX_PID" 2>/dev/null || true
    fi

    if [ -n "$FPM_PID" ] && kill -0 "$FPM_PID" 2>/dev/null; then
        kill -TERM "$FPM_PID" 2>/dev/null || true
        wait "$FPM_PID" 2>/dev/null || true
    fi

    exit "$exit_code"
}

trap 'shutdown 0' TERM INT

php-fpm -F &
FPM_PID=$!

if ! php -r 'for ($i = 0; $i < 100; $i++) { $socket = @fsockopen("127.0.0.1", 9000, $errno, $errstr, 0.1); if ($socket !== false) { fclose($socket); exit(0); } usleep(100000); } exit(1);'; then
    echo "ranksystem: php-fpm did not become ready" >&2
    shutdown 1
fi

nginx -g 'daemon off;' &
NGINX_PID=$!

su-exec www-data "$BOT_SUPERVISOR" &
WATCHDOG_PID=$!

while :; do
    if ! kill -0 "$FPM_PID" 2>/dev/null; then
        echo "ranksystem: php-fpm exited unexpectedly" >&2
        shutdown 1
    fi

    if ! kill -0 "$NGINX_PID" 2>/dev/null; then
        echo "ranksystem: nginx exited unexpectedly" >&2
        shutdown 1
    fi

    if ! kill -0 "$WATCHDOG_PID" 2>/dev/null; then
        echo "ranksystem: bot watchdog exited; restarting it" >&2
        su-exec www-data "$BOT_SUPERVISOR" &
        WATCHDOG_PID=$!
    fi

    sleep 2
done
