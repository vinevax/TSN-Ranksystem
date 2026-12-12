FROM php:8.6-fpm-alpine

ARG RS_VERSION=dev

LABEL org.opencontainers.image.title="TSN Ranksystem" \
      org.opencontainers.image.description="TeamSpeak 3 rank system web interface and bot" \
      org.opencontainers.image.source="https://github.com/vinevax/TSN-Ranksystem" \
      org.opencontainers.image.version="${RS_VERSION}" \
      org.opencontainers.image.licenses="GPL-3.0"

WORKDIR /var/www/html

RUN apk add --no-cache \
        libzip \
        oniguruma \
        nginx \
        procps \
        su-exec \
        tini \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        libzip-dev \
        oniguruma-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring zip \
    && sed -i 's/^listen = 9000$/listen = 127.0.0.1:9000/' /usr/local/etc/php-fpm.d/zz-docker.conf \
    && rm -rf /tmp/* \
    && apk del .build-deps

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-ranksystem.ini

COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/nginx-ranksystem.conf /etc/nginx/http.d/ranksystem.conf
RUN rm -f /etc/nginx/http.d/default.conf \
    && sed -i \
        -e '/fastcgi_param  HTTPS/d' \
        -e '/fastcgi_param  SERVER_NAME/d' \
        -e '/fastcgi_param  SERVER_PORT/d' \
        /etc/nginx/fastcgi_params

COPY --chown=www-data:www-data . /var/www/html
COPY --chown=www-data:www-data docker/dbconfig.default.php /var/www/html/other/dbconfig.php

RUN rm -rf /var/www/html/docker \
    && mkdir -p /var/www/html/logs /var/www/html/avatars /var/www/html/update \
    && chown www-data:www-data /var/www/html/logs /var/www/html/avatars /var/www/html/update \
    && chmod -R u+rwX,go+rX /var/www/html \
    && chmod 0640 /var/www/html/other/dbconfig.php

COPY docker/entrypoint.sh /usr/local/bin/ranksystem-entrypoint
COPY docker/bot-supervisor.sh /usr/local/bin/ranksystem-bot-supervisor
COPY docker/bootstrap.php /usr/local/lib/ranksystem/bootstrap.php
COPY docker/dbconfig.default.php /usr/local/lib/ranksystem/dbconfig.default.php
RUN chmod 0755 /usr/local/bin/ranksystem-entrypoint /usr/local/bin/ranksystem-bot-supervisor \
    && chmod 0644 /usr/local/lib/ranksystem/bootstrap.php /usr/local/lib/ranksystem/dbconfig.default.php

ENV RS_DISABLE_SELF_UPDATE=1 \
    RS_VERSION=${RS_VERSION}

VOLUME ["/var/www/html/logs", "/var/www/html/avatars", "/var/www/html/update"]

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD wget -q -O /dev/null http://127.0.0.1/ || exit 1

ENTRYPOINT ["/sbin/tini", "--", "/usr/local/bin/ranksystem-entrypoint"]
CMD ["start"]
