#!/bin/sh

set -e

echo "Demarrage de Kourekama..."

# Port fourni par Render
PORT="${PORT:-10000}"

sed -i "s/__PORT__/${PORT}/g" /etc/nginx/sites-available/default

# Préparer les répertoires Laravel
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

# Lien public/storage si nécessaire
php artisan storage:link --force || true

# Mettre en cache la configuration et les vues
php artisan config:cache
php artisan view:cache

# Exécuter les migrations et seeders sur PostgreSQL
echo "Execution des migrations et seeders..."
php artisan migrate --force
php artisan db:seed --force

echo "Kourekama est pret."

# Démarrer Supervisor avec le fichier copié dans conf.d
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
