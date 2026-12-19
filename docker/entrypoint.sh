#!/bin/sh
# Prepares MotoCare inside the container, then starts the given command.
# 1. Makes sure there is an app key (kept in the storage volume locally,
#    or derived from the APP_KEY secret on a host such as Render).
# 2. On a host that gives a PORT (Render), makes Apache listen on it.
# 3. Waits for the database, creates the tables, and loads the demo
#    data the first time (when there are no users yet).
# Works with MySQL/MariaDB (docker compose) and PostgreSQL (Render).
set -e
cd /var/www/html

# App key: Laravel needs "base64:" + 32 random bytes.
if [ -z "$APP_KEY" ]; then
    KEY_FILE=storage/app/.docker-app-key
    if [ ! -s "$KEY_FILE" ]; then
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$KEY_FILE"
    fi
    APP_KEY=$(cat "$KEY_FILE")
elif [ "${APP_KEY#base64:}" = "$APP_KEY" ]; then
    # A plain secret (e.g. one Render generated): turn it into a valid key.
    APP_KEY=$(php -r 'echo "base64:".base64_encode(hash("sha256", getenv("APP_KEY"), true));')
fi
export APP_KEY

# Public address on Render, unless APP_URL was set by hand.
if [ -z "$APP_URL" ] && [ -n "$RENDER_EXTERNAL_URL" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

# Listen on the port the host asks for (Render sets PORT).
if [ -n "$PORT" ] && [ "$PORT" != "80" ]; then
    sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
    sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
fi

# Runs PHP with Laravel loaded, so it works for any database driver.
laravel_php() {
    php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); '"$1"
}

echo "Waiting for the database (${DB_CONNECTION:-mysql})..."
tries=0
until laravel_php 'Illuminate\Support\Facades\DB::connection()->getPdo();' >/dev/null 2>&1; do
    tries=$((tries + 1))
    if [ "$tries" -ge 60 ]; then
        echo "The database did not answer after 2 minutes." >&2
        laravel_php 'Illuminate\Support\Facades\DB::connection()->getPdo();' || true
        exit 1
    fi
    sleep 2
done

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
    users=$(laravel_php 'echo App\Models\User::count();')
    if [ "$users" = "0" ]; then
        echo "Empty database: loading the demo data."
        php artisan db:seed --force
    fi
fi

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
exec "$@"
