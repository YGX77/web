@echo off
REM Run the platform locally on Windows. Requires PHP 8.3+ (e.g. Laravel Herd: https://herd.laravel.com).
chcp 65001 >nul
cd /d "%~dp0"

where php >nul 2>nul
if errorlevel 1 (
    echo PHP 8.3+ is required. Install Laravel Herd from https://herd.laravel.com then run this file again.
    pause
    exit /b 1
)

if not exist vendor (
    where composer >nul 2>nul
    if errorlevel 1 (
        echo Run "composer install" first.
        pause
        exit /b 1
    )
    call composer install --no-interaction
)

if not exist .env (
    copy .env.example .env >nul
    php -r "file_put_contents('.env', preg_replace('/^APP_URL=.*/m', 'APP_URL=http://127.0.0.1:8000', file_get_contents('.env')));"
    echo PUBLIC_STORAGE_IN_WEBROOT=true>> .env
    php artisan key:generate --force
)

if not exist database\database.sqlite (
    type nul > database\database.sqlite
    php artisan migrate --force --seed --seeder=DemoSeeder
) else (
    php artisan migrate --force
)
if not exist public\storage mkdir public\storage

echo.
echo   Platform running at:  http://127.0.0.1:8000
echo   Admin:                http://127.0.0.1:8000/admin
echo   Close this window to stop.
echo.
start "" http://127.0.0.1:8000
php artisan serve --host=127.0.0.1 --port=8000
