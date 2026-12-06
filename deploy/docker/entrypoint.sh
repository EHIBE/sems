#!/bin/sh
set -eu

APP_ROOT=/var/www/html
DATA_DIR=${SEMS_DATA_DIR:-/data}
cd "$APP_ROOT"

if [ -z "${APP_KEY:-}" ]; then
    echo 'APP_KEY is required.' >&2
    exit 1
fi

mkdir -p \
    "$DATA_DIR/database" \
    "$DATA_DIR/storage/app/public" \
    "$DATA_DIR/storage/framework/cache/data" \
    "$DATA_DIR/storage/framework/sessions" \
    "$DATA_DIR/storage/framework/views" \
    "$DATA_DIR/storage/logs" \
    bootstrap/cache

# These paths are image-local on startup; persistent content lives under /data.
rm -rf storage/app storage/framework storage/logs
ln -s "$DATA_DIR/storage/app" storage/app
ln -s "$DATA_DIR/storage/framework" storage/framework
ln -s "$DATA_DIR/storage/logs" storage/logs

# Re-create the public storage link without following an existing symlink.
rm -f public/storage
ln -s "$APP_ROOT/storage/app/public" public/storage

NEW_DB=false
if [ "${DB_CONNECTION:-sqlite}" = sqlite ]; then
    DB_FILE=${DB_DATABASE:-$DATA_DIR/database/database.sqlite}
    mkdir -p "$(dirname "$DB_FILE")"
    if [ ! -e "$DB_FILE" ]; then
        touch "$DB_FILE"
        NEW_DB=true
        echo "Created SQLite database: $DB_FILE"
    fi
fi

# This entrypoint expects to run as root before starting services.
chown -R www-data:www-data "$DATA_DIR" bootstrap/cache
chmod -R ug+rwX "$DATA_DIR" bootstrap/cache

# Composer scripts were disabled at build time: discover packages at runtime.
php artisan package:discover --ansi --no-interaction

# Maintain schema before any workers or web processes start.
php artisan migrate --force --no-interaction

# First-boot seed, or reseed if a SQLite file was explicitly replaced.
if [ "${SEMS_SEED_ON_FIRST_BOOT:-true}" = true ]; then
    if [ "$NEW_DB" = true ] || [ ! -f "$DATA_DIR/.seeded" ]; then
        if [ "${APP_ENV:-production}" = production ]; then
            echo 'Seeding the production baseline...'
            php artisan db:seed --class=ProductionSeeder --force --no-interaction
        else
            echo 'Seeding test data...'
            php artisan db:seed --force --no-interaction
        fi
        touch "$DATA_DIR/.seeded"
    fi
fi

php artisan optimize
php artisan filament:optimize
chown -R www-data:www-data bootstrap/cache "$DATA_DIR/storage"

exec "$@"
