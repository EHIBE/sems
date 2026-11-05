#!/bin/sh
set -eu

APP_ROOT="/var/www/html"
DATA_DIR="${SEMS_DATA_DIR:-/data}"

cd "$APP_ROOT"

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is required." >&2
    exit 1
fi

mkdir -p \
    "$DATA_DIR/database" \
    "$DATA_DIR/storage/app/public" \
    "$DATA_DIR/storage/framework/cache/data" \
    "$DATA_DIR/storage/framework/sessions" \
    "$DATA_DIR/storage/framework/views" \
    "$DATA_DIR/storage/logs"

rm -rf storage/app storage/framework storage/logs
ln -s "$DATA_DIR/storage/app" storage/app
ln -s "$DATA_DIR/storage/framework" storage/framework
ln -s "$DATA_DIR/storage/logs" storage/logs
ln -sfn "$APP_ROOT/storage/app/public" public/storage

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-$DATA_DIR/database/database.sqlite}"

    if [ ! -f "$DB_FILE" ]; then
        touch "$DB_FILE"
    fi
fi

php artisan migrate --force --no-interaction

if [ "${SEMS_SEED_ON_FIRST_BOOT:-true}" = "true" ] && [ ! -f "$DATA_DIR/.seeded" ]; then
    php artisan db:seed --force --no-interaction
    touch "$DATA_DIR/.seeded"
fi

php artisan optimize

chown -R www-data:www-data "$DATA_DIR" storage bootstrap/cache public/storage
chmod -R ug+rwX "$DATA_DIR" storage bootstrap/cache

exec "$@"
