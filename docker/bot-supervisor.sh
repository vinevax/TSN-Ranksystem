#!/bin/sh
set -eu

APP_DIR=/var/www/html
CHECK_INTERVAL="${RS_BOT_CHECK_INTERVAL:-30}"

stop_bot() {
    trap - TERM INT
    php "$APP_DIR/worker.php" stop >/dev/null 2>&1 || true
    exit 0
}

trap stop_bot TERM INT

while :; do
    if [ "${RS_BOT_AUTOSTART:-1}" = "1" ]; then
        php "$APP_DIR/worker.php" check >/dev/null 2>&1 || true
    fi

    sleep "$CHECK_INTERVAL"
done
