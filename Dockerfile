# syntax=docker/dockerfile:1

FROM php:8.5-fpm-bookworm AS php-base

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1 \
    APP_ENV=production \
    APP_DEBUG=false

WORKDIR /var/www/html

# sqlite3, pdo_sqlite and opcache are already compiled into the base image (PHP
# 8.5 ships ext/sqlite3 without a config.m4), so only the missing extensions are
# built here. The opcache settings below apply to the built-in extension.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates curl git gnupg \
        libfreetype6-dev libicu-dev libjpeg62-turbo-dev \
        libpng-dev libsqlite3-dev libzip-dev unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j2 bcmath exif gd intl pdo_mysql zip \
    && printf '%s\n' \
        'opcache.enable=1' \
        'opcache.enable_cli=0' \
        'opcache.memory_consumption=192' \
        'opcache.interned_strings_buffer=16' \
        'opcache.max_accelerated_files=20000' \
        'opcache.validate_timestamps=0' \
        'expose_php=Off' \
        'memory_limit=512M' \
        'upload_max_filesize=256M' \
        'post_max_size=260M' \
        'max_execution_time=300' \
        'max_input_time=300' \
        > /usr/local/etc/php/conf.d/sems.ini \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

FROM php-base AS build

# Node.js is only used to compile the frontend.
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# The npm workspaces must exist before installing, or their dependencies
# (pinia, reka-ui, workbox, ...) are not installed and the PWA build fails.
COPY package.json package-lock.json ./
COPY frontend ./frontend
RUN npm ci --no-audit --no-fund

COPY . .
# Laravel package discovery is performed by the entrypoint, once runtime
# environment variables and writable storage are available.
# storage/framework is excluded from the build context, but the Wayfinder Vite
# plugin boots artisan and renders its .blade.ts templates during the build, and
# Blade refuses to compile without a view cache directory. Create the runtime
# skeleton before the frontend build, not after it.
# Composer scripts are disabled here, so Filament's public CSS and JS are
# published explicitly instead of by filament:upgrade.
RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && composer dump-autoload --no-dev --optimize --no-scripts \
    && php artisan filament:assets --no-interaction \
    && npm run build \
    && npm run build:pwa \
    && rm -rf node_modules

FROM php-base AS runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends nginx supervisor \
    && rm -rf /var/lib/apt/lists/* /etc/nginx/sites-enabled/default /var/www/html/*

WORKDIR /var/www/html

COPY --from=build /var/www/html/app ./app
COPY --from=build /var/www/html/artisan ./artisan
COPY --from=build /var/www/html/bootstrap ./bootstrap
COPY --from=build /var/www/html/composer.json ./composer.json
COPY --from=build /var/www/html/config ./config
COPY --from=build /var/www/html/database ./database
COPY --from=build /var/www/html/public ./public
COPY --from=build /var/www/html/resources ./resources
COPY --from=build /var/www/html/routes ./routes
COPY --from=build /var/www/html/storage ./storage
COPY --from=build /var/www/html/vendor ./vendor
# If SEMS uses lang/, include it here as well:
# COPY --from=build /var/www/html/lang ./lang

COPY deploy/docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY deploy/docker/supervisor.conf /etc/supervisor/conf.d/sems.conf
COPY deploy/docker/entrypoint.sh /usr/local/bin/docker-entrypoint

RUN mkdir -p storage/app/public storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod 0755 /usr/local/bin/docker-entrypoint \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache \
    && nginx -t

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
    CMD curl -fsS http://127.0.0.1/api/v1/health >/dev/null || exit 1

ENTRYPOINT ["docker-entrypoint"]
CMD ["supervisord", "-n", "-c", "/etc/supervisor/supervisord.conf"]
