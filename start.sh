#!/usr/bin/env bash
# Run the platform locally (macOS / Linux). Requires PHP 8.3+.
# First run: installs dependencies (if missing), creates .env and a demo database.
set -e
cd "$(dirname "$0")"

if ! command -v php >/dev/null 2>&1; then
    echo "PHP 8.3+ is required. Install it (e.g. Laravel Herd: https://herd.laravel.com) and run this again."
    exit 1
fi

if [ ! -d vendor ]; then
    if command -v composer >/dev/null 2>&1; then composer install --no-interaction; else echo "Run 'composer install' first."; exit 1; fi
fi

if [ ! -f .env ]; then
    cp .env.example .env
    sed -i.bak 's|^APP_URL=.*|APP_URL=http://127.0.0.1:8000|' .env && rm -f .env.bak
    echo "PUBLIC_STORAGE_IN_WEBROOT=true" >> .env
    php artisan key:generate --force
fi

if [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
    php artisan migrate --force --seed --seeder=DemoSeeder
else
    php artisan migrate --force
fi
mkdir -p public/storage

echo ""
echo "  Platform running at:  http://127.0.0.1:8000"
echo "  Admin:                http://127.0.0.1:8000/admin"
echo "  Press Ctrl+C to stop."
echo ""
( sleep 2; (command -v open >/dev/null && open http://127.0.0.1:8000) || (command -v xdg-open >/dev/null && xdg-open http://127.0.0.1:8000) || true ) &
php artisan serve --host=127.0.0.1 --port=8000
