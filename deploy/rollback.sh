#!/usr/bin/env bash
set -euo pipefail

APP_ROOT="${APP_ROOT:-/var/www/trackbase-uss}"
PREVIOUS_RELEASE="${1:?Usage: rollback.sh <path of the previous release directory>}"
CURRENT_LINK="${APP_ROOT}/current"
SMOKE_URL="${SMOKE_URL:-https://uss.example.edu.ph}"

if [ ! -f "${PREVIOUS_RELEASE}/artisan" ]; then
    echo "The release directory ${PREVIOUS_RELEASE} does not contain artisan." >&2
    exit 1
fi

echo "Switching back to ${PREVIOUS_RELEASE}"
ln -sfn "${PREVIOUS_RELEASE}" "${CURRENT_LINK}.next"
mv -Tf "${CURRENT_LINK}.next" "${CURRENT_LINK}"

echo "Restarting the queue workers and Reverb"
php "${CURRENT_LINK}/artisan" queue:restart
sudo supervisorctl restart "uss-queue:*" uss-reverb

echo "Running the smoke checks"
curl --fail --silent --show-error --max-time 15 "${SMOKE_URL}/up" > /dev/null
curl --fail --silent --show-error --max-time 15 "${SMOKE_URL}/api/v1/health" > /dev/null

echo "Rolled back. The database restore point taken before the failed migration is restored by hand, see the runbook."
