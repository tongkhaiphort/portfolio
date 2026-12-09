#!/bin/sh
set -eu

# Ensure writable runtime & disk mount directories exist on every container start
mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chmod -R 775 storage bootstrap/cache || true

if [ ! -e public/storage ]; then
    php artisan storage:link || true
fi

# Clear file-based build caches before migrations so runtime env vars apply and DB cache isn't queried before tables exist
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Retry migrations briefly in case Render Postgres is waking up on cold boot
attempt=1
max_attempts=5
until php artisan migrate --force; do
    if [ "$attempt" -ge "$max_attempts" ]; then
        echo "Database migration failed after ${max_attempts} attempts." >&2
        exit 1
    fi
    echo "Waiting for database before running migrations (attempt ${attempt}/${max_attempts})..."
    attempt=$((attempt + 1))
    sleep 2
done

# Idempotent seeders (use firstOrCreate so updated passwords/profiles are preserved)
php artisan db:seed --class=UserSeeder --force
php artisan db:seed --class=ProfileSeeder --force

# Cache configuration, routes, and views for production performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
