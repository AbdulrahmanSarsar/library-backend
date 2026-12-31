#!/usr/bin/env bash
# Runs on the server during every deploy (called by .github/workflows/deploy.yml).
#   bash scripts/release.sh down     -> maintenance mode on
#   bash scripts/release.sh release  -> migrate, cache, storage link, back online
#   bash scripts/release.sh up       -> back online (used when a deploy fails)
set -euo pipefail

# The command-line `php` on Hostinger can be older than the web PHP (8.2 vs 8.3),
# so pick the newest PHP 8.3+ binary available. Override with PHP_BIN=... if needed.
find_php() {
  for bin in "${PHP_BIN:-}" /opt/alt/php85/usr/bin/php /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php php8.4 php8.3 php; do
    [ -n "$bin" ] || continue
    command -v "$bin" >/dev/null 2>&1 || continue
    if "$bin" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' 2>/dev/null; then echo "$bin"; return; fi
  done
  echo "No PHP 8.3+ binary found. Set PHP_BIN." >&2
  exit 1
}
PHP="$(find_php)"

case "${1:-release}" in
  down)
    "$PHP" artisan down --retry=15 || true
    ;;
  up)
    "$PHP" artisan up
    ;;
  release)
    echo "Using $("$PHP" -r 'echo PHP_BINARY." ".PHP_VERSION;')"
    mkdir -p storage/framework/{cache/data,sessions,views} storage/app/public storage/logs bootstrap/cache
    "$PHP" artisan migrate --force
    "$PHP" artisan optimize:clear
    "$PHP" artisan optimize
    [ -e public/storage ] || "$PHP" artisan storage:link
    "$PHP" artisan up
    "$PHP" artisan library:integrations || echo "Integration readiness check unavailable"
    echo "Released $(cat VERSION 2>/dev/null || echo unknown)"
    ;;
  php-path)
    command -v "$PHP"
    ;;
  *)
    echo "Unknown step: $1" >&2; exit 1
    ;;
esac
