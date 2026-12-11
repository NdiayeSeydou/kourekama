#!/bin/sh

set -e

echo "Demarrage de Kourekama..."

PORT="${PORT:-10000}"
sed -i "s/__PORT__/${PORT}/g" /etc/nginx/sites-available/default

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

php artisan storage:link --force || true
php artisan config:cache
php artisan view:cache

if [ "${RUN_MIGRATIONS_ON_START:-false}" = "true" ]; then
    echo "Execution des migrations et seeders..."
    php artisan migrate --force
    php artisan db:seed --force
fi

echo "Kourekama est pret."

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
