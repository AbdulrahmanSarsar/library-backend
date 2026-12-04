#!/usr/bin/env bash
# Runs on the server after every deploy (called by .github/workflows/deploy.yml).
set -euo pipefail

mkdir -p storage/framework/{cache/data,sessions,views} storage/app/public storage/logs bootstrap/cache

php artisan migrate --force
php artisan optimize:clear
php artisan optimize
[ -e public/storage ] || php artisan storage:link
php artisan up

echo "Released $(cat VERSION 2>/dev/null || echo unknown)"
