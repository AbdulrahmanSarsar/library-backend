#!/usr/bin/env bash
# One-time setup on the Hostinger server. Run it over SSH:
#   bash <(curl -fsSL https://raw.githubusercontent.com/AbdulrahmanSarsar/library-backend/main/scripts/server-setup.sh) api.yourdomain.com
# It creates the app folder, points the domain at Laravel's public/ folder and writes .env.
set -euo pipefail

DOMAIN="${1:?Usage: server-setup.sh <domain>}"
SITE="$HOME/domains/$DOMAIN"
APP="$SITE/laravel"

[ -d "$SITE" ] || { echo "Folder $SITE not found. Add the domain/subdomain in hPanel first."; exit 1; }
mkdir -p "$APP/storage/framework/cache/data" "$APP/storage/framework/sessions" "$APP/storage/framework/views" \
         "$APP/storage/app/public" "$APP/storage/logs" "$APP/bootstrap/cache" "$APP/public"

# Point the web root at Laravel's public/ folder.
if [ -d "$SITE/public_html" ] && [ ! -L "$SITE/public_html" ]; then
  mv "$SITE/public_html" "$SITE/public_html.bak.$(date +%s)"
fi
ln -sfn "$APP/public" "$SITE/public_html"

if [ -f "$APP/.env" ]; then
  echo ".env already exists, leaving it alone."
else
  read -rp "Database name: " DB_DATABASE
  read -rp "Database user: " DB_USERNAME
  read -rsp "Database password: " DB_PASSWORD; echo
  cat > "$APP/.env" <<ENV
APP_NAME="Library API"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=https://$DOMAIN
APP_LOCALE=ar
APP_FALLBACK_LOCALE=en

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=$DB_DATABASE
DB_USERNAME=$DB_USERNAME
DB_PASSWORD="$DB_PASSWORD"

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=public
LOG_CHANNEL=daily
LOG_LEVEL=warning
ENV
  chmod 600 "$APP/.env"
  echo ".env written."
fi

echo
echo "Done. App folder for GitHub (DEPLOY_PATH): domains/$DOMAIN/laravel"
echo "PHP on the command line: $(php -v | head -1)"
