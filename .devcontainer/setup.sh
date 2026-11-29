#!/usr/bin/env bash
# One-time setup when the Codespace is created: dependencies, .env, demo database.
set -euo pipefail
cd "$(dirname "$0")/.."

composer install --no-interaction --prefer-dist

if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --force
fi

# Public URL of this Codespace (port 8000), so links and assets point to the right address.
if [ -n "${CODESPACE_NAME:-}" ]; then
    URL="https://${CODESPACE_NAME}-8000.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN}"
    sed -i "s|^APP_URL=.*|APP_URL=${URL}|" .env
    grep -q '^FORCE_APP_URL=' .env || echo "FORCE_APP_URL=true" >> .env
fi

touch database/database.sqlite
php artisan migrate --force --seed --seeder=DemoSeeder
php artisan storage:link || true
