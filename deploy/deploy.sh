#!/usr/bin/env bash
set -euo pipefail

APP_ROOT="${APP_ROOT:-/var/www/sems}"
RELEASE_DIR="${1:?Usage: deploy.sh <path to the unpacked tagged release with the CI frontend builds>}"
SHARED_DIR="${APP_ROOT}/shared"
CURRENT_LINK="${APP_ROOT}/current"
SMOKE_URL="${SMOKE_URL:-https://sems.example.edu.ph}"

if [ ! -f "${RELEASE_DIR}/artisan" ]; then
    echo "The release directory ${RELEASE_DIR} does not contain artisan." >&2
    exit 1
fi

if [ ! -f "${SHARED_DIR}/.env" ]; then
    echo "The shared environment file ${SHARED_DIR}/.env is missing." >&2
    exit 1
fi

if [ ! -d "${RELEASE_DIR}/public/volunteer" ] || [ ! -d "${RELEASE_DIR}/public/judge" ] || [ ! -d "${RELEASE_DIR}/public/build" ]; then
    echo "The release has no CI frontend builds (public/build, public/volunteer, public/judge)." >&2
    exit 1
fi

echo "Linking the shared environment and storage"
ln -sfn "${SHARED_DIR}/.env" "${RELEASE_DIR}/.env"
rm -rf "${RELEASE_DIR}/storage"
ln -sfn "${SHARED_DIR}/storage" "${RELEASE_DIR}/storage"

echo "Installing production dependencies"
cd "${RELEASE_DIR}"
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

echo "Removing tests from the release"
find app -type d -name Tests -prune -exec rm -rf {} +

echo "Taking a database restore point"
if [ -L "${CURRENT_LINK}" ]; then
    php "${CURRENT_LINK}/artisan" backup:run --only-db --disable-notifications --isolated
fi

echo "Running migrations"
php artisan migrate --force

echo "Optimising the application"
php artisan optimize
php artisan filament:optimize

echo "Switching the current release"
PREVIOUS_RELEASE=""
if [ -L "${CURRENT_LINK}" ]; then
    PREVIOUS_RELEASE="$(readlink -f "${CURRENT_LINK}")"
fi
ln -sfn "${RELEASE_DIR}" "${CURRENT_LINK}.next"
mv -Tf "${CURRENT_LINK}.next" "${CURRENT_LINK}"

echo "Restarting the queue workers and Reverb"
php artisan queue:restart
sudo supervisorctl restart "sems-queue:*" sems-reverb

echo "Running the smoke checks"
curl --fail --silent --show-error --max-time 15 "${SMOKE_URL}/up" > /dev/null
curl --fail --silent --show-error --max-time 15 "${SMOKE_URL}/api/v1/health" > /dev/null
curl --fail --silent --show-error --max-time 15 "${SMOKE_URL}/" > /dev/null

echo "Deployed ${RELEASE_DIR}"
if [ -n "${PREVIOUS_RELEASE}" ]; then
    echo "Previous release for rollback: ${PREVIOUS_RELEASE}"
fi
