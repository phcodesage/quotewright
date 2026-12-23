#!/bin/sh
# Runs on every start. On Render's free plan the disk is wiped each time, so
# the database is made fresh here and each visitor's demo is filled when they open it.
set -e

# Render makes a random 256-bit value but leaves out the "base64:" that Laravel
# looks for. With no key at all, a new one is fine: old sessions are gone anyway.
if [ -z "$APP_KEY" ]; then
    APP_KEY=$(php artisan key:generate --show --no-ansi)
elif [ "${APP_KEY#base64:}" = "$APP_KEY" ] && [ ${#APP_KEY} -eq 44 ]; then
    APP_KEY="base64:$APP_KEY"
fi
export APP_KEY
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:$PORT}}"

touch database/database.sqlite
php artisan migrate --force
php artisan optimize

exec frankenphp run --config /etc/caddy/Caddyfile
