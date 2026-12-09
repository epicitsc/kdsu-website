#!/usr/bin/env bash
# Deploy the latest code from GitHub on the production server.
# Run from the project folder as the deploy user:  ./deploy.sh
# It never seeds the database and never touches .env.
set -euo pipefail

cd "$(dirname "$0")"

php artisan down --retry=15 || true
trap 'php artisan up' EXIT          # always bring the site back up, even on error

git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan storage:link 2>/dev/null || true

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:optimize

echo "Deployed $(git rev-parse --short HEAD)"
