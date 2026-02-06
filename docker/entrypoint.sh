#!/usr/bin/env sh
set -eu

cd /var/www/html

# Ensure writable directories exist (volumes may be empty on first boot)
mkdir -p \
  storage/framework/cache \
  storage/framework/sessions \
  storage/framework/views \
  storage/logs \
  bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache || true

# Laravel optimizations that are safe to run at container start
php artisan package:discover --ansi --no-interaction || true

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  php artisan migrate --force --no-interaction
fi

if [ "${RUN_SEEDS:-false}" = "true" ]; then
  php artisan db:seed --class=Database\\Seeders\\RccgDirectorySeeder --force --no-interaction
fi

exec "$@"
