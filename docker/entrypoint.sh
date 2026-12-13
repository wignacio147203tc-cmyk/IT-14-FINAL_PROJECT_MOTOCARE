#!/bin/sh
# Prepares MotoCare inside the container, then starts the given command.
# 1. Creates an app key once and keeps it in the storage volume.
# 2. Waits for the database, creates the tables, and loads the demo
#    data the first time (when there are no users yet).
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
    KEY_FILE=storage/app/.docker-app-key
    if [ ! -s "$KEY_FILE" ]; then
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$KEY_FILE"
    fi
    APP_KEY=$(cat "$KEY_FILE")
    export APP_KEY
fi

echo "Waiting for the database at ${DB_HOST}:${DB_PORT}..."
tries=0
until php -r 'new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));' 2>/dev/null; do
    tries=$((tries + 1))
    if [ "$tries" -ge 60 ]; then
        echo "The database did not answer after 2 minutes." >&2
        exit 1
    fi
    sleep 2
done

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
    users=$(php -r '$db = new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); echo $db->query("SELECT COUNT(*) FROM users")->fetchColumn();')
    if [ "$users" = "0" ]; then
        echo "Empty database: loading the demo data."
        php artisan db:seed --force
    fi
fi

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
exec "$@"
