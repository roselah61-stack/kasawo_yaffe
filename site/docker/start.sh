#!/bin/sh
# Starts the Kasawo Eyaffe site on Render.
# With DB_URL set (Neon Postgres) the data is permanent: migrations only add what is new, and nothing is ever wiped.
# Without DB_URL it falls back to a throwaway SQLite file, rebuilt on every start (the old review-copy behaviour).
set -e
cd /var/www/html

# Render's generateValue gives a bare base64 key; Laravel expects the "base64:" prefix.
case "$APP_KEY" in
    "") APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
        echo "APP_KEY not set: using a temporary key, so everyone is signed out on each restart." ;;
    base64:*) ;;
    *) APP_KEY="base64:$APP_KEY" ;;
esac
export APP_KEY

mkdir -p storage/logs storage/app/public storage/framework/views storage/framework/sessions storage/framework/cache/data bootstrap/cache

if [ "$DB_CONNECTION" = "pgsql" ] && [ -n "$DB_URL" ]; then
    echo "Database: Neon Postgres (permanent). Running new migrations only."
    # Use the direct (non-pooled) host for migrations when one is given.
    if [ -n "$DB_URL_DIRECT" ]; then
        DB_URL="$DB_URL_DIRECT" php artisan migrate --force --no-interaction
    else
        php artisan migrate --force --no-interaction
    fi
else
    echo "WARNING: DB_URL is not set, so this start uses a temporary SQLite database that is erased on restart."
    export DB_CONNECTION=sqlite
    unset DB_URL
    rm -f database/database.sqlite
    touch database/database.sqlite
    php artisan migrate --force --no-interaction
fi

# Load the real content (and sample data outside production) only into an empty database.
php artisan kasawo:seed-if-empty --no-interaction

# The admin account comes from ADMIN_EMAIL and ADMIN_PASSWORD, set privately in the Render dashboard.
if [ -n "$ADMIN_EMAIL" ] && [ -n "$ADMIN_PASSWORD" ]; then
    php artisan kasawo:admin "$ADMIN_EMAIL" --name="${ADMIN_NAME:-Admin}" --no-interaction
else
    echo "ADMIN_EMAIL / ADMIN_PASSWORD not set: no admin account was created."
fi

php artisan storage:link --force --no-interaction >/dev/null 2>&1 || true
php artisan optimize --no-interaction
chown -R www-data:www-data storage bootstrap/cache database

# Listen on the port Render gives us.
sed -ri "s/^Listen .*/Listen ${PORT:-10000}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT:-10000}>/" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
