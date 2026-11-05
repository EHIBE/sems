# syntax=docker/dockerfile:1

FROM php:8.5-fpm-bookworm AS php-base

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        git \
        gnupg \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" bcmath exif gd intl opcache pdo_mysql zip \
    && printf '%s\n' \
        'opcache.enable=1' \
        'opcache.enable_cli=0' \
        'opcache.memory_consumption=192' \
        'opcache.interned_strings_buffer=16' \
        'opcache.max_accelerated_files=20000' \
        'opcache.validate_timestamps=1' \
        'opcache.revalidate_freq=2' \
        'expose_php=Off' \
        'memory_limit=512M' \
        'upload_max_filesize=6M' \
        'post_max_size=8M' \
        'max_execution_time=60' \
        > /usr/local/etc/php/conf.d/sems.ini \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

FROM php-base AS assets

ARG APP_URL=http://localhost:14003

RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && npm install --global npm@11 --no-fund --no-audit \
    && rm -rf /var/lib/apt/lists/*

COPY composer.json composer.lock ./

RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .

RUN cp .env.example .env \
    && composer install --no-dev --optimize-autoloader --prefer-dist --no-interaction \
    && php artisan key:generate --force \
    && sed -i "s|^APP_URL=.*|APP_URL=${APP_URL}|" .env \
    && sed -i 's|^DB_CONNECTION=mysql|DB_CONNECTION=sqlite|; s|^DB_DATABASE=sems|DB_DATABASE=/tmp/build.sqlite|' .env \
    && touch /tmp/build.sqlite \
    && php artisan migrate --force --no-interaction \
    && npm ci --ignore-scripts --no-audit --no-fund \
    && npm run build \
    && npm run build:pwa \
    && rm -f .env /tmp/build.sqlite

FROM php-base AS runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends nginx supervisor \
    && rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default /var/www/html/*

COPY --from=assets /var/www/html/app ./app
COPY --from=assets /var/www/html/artisan ./artisan
COPY --from=assets /var/www/html/bootstrap ./bootstrap
COPY --from=assets /var/www/html/composer.json ./composer.json
COPY --from=assets /var/www/html/config ./config
COPY --from=assets /var/www/html/database ./database
COPY --from=assets /var/www/html/public ./public
COPY --from=assets /var/www/html/resources ./resources
COPY --from=assets /var/www/html/routes ./routes
COPY --from=assets /var/www/html/storage ./storage
COPY --from=assets /var/www/html/vendor ./vendor

COPY deploy/docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY deploy/docker/supervisor.conf /etc/supervisor/conf.d/sems.conf
COPY deploy/docker/entrypoint.sh /usr/local/bin/docker-entrypoint

RUN chmod 0755 /usr/local/bin/docker-entrypoint \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD curl -fsS http://127.0.0.1/up >/dev/null || exit 1

ENTRYPOINT ["docker-entrypoint"]
CMD ["supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
