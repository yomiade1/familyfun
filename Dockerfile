# Family Fun: one image running the web server (nginx + PHP-FPM), the queue
# worker, the scheduler and Reverb (the live quiz's socket) under supervisord.
# The database and uploads live on the volume mounted at /data.

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# The runtime stage below installs ext-intl (Filament needs it); this stage only fetches files.
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --no-autoloader --prefer-dist --ignore-platform-req=ext-intl
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --ignore-platform-req=ext-intl

FROM php:8.4-fpm-alpine

# GD (with JPEG, PNG and WebP) makes Discover pictures smaller on upload (Milestone 10).
RUN apk add --no-cache nginx supervisor sqlite icu-libs libpq libzip libpng libjpeg-turbo libwebp \
 && apk add --no-cache --virtual .build $PHPIZE_DEPS icu-dev postgresql-dev libzip-dev libpng-dev libjpeg-turbo-dev libwebp-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" intl pdo_pgsql pcntl opcache zip gd exif \
 && apk del .build \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php.ini "$PHP_INI_DIR/conf.d/familyfun.ini"
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-familyfun.conf
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/headers-base.conf /etc/nginx/familyfun-headers-base.conf
COPY docker/headers.conf /etc/nginx/familyfun-headers.conf
COPY docker/headers-classic.conf /etc/nginx/familyfun-headers-classic.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/familyfun-entrypoint

WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html

# Uploads and everything written at run time go to the volume.
RUN rm -rf storage/app .env database/database.sqlite database/browser.sqlite \
 && php artisan package:discover --no-interaction \
 && php artisan filament:assets --no-interaction \
 && ln -s /data/app storage/app \
 && chmod +x /usr/local/bin/familyfun-entrypoint \
 && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=database \
    BROADCAST_CONNECTION=reverb \
    REVERB_APP_ID=familyfun \
    REVERB_APP_KEY=familyfun \
    REVERB_HOST=127.0.0.1 \
    REVERB_PORT=8080 \
    REVERB_SCHEME=http

VOLUME /data
EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
  CMD wget -q -O /dev/null http://127.0.0.1/up || exit 1

ENTRYPOINT ["familyfun-entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
