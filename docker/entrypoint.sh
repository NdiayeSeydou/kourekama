
#!/bin/sh

set -e

echo "Demarrage de Kourekama..."

# Port fourni par Render
PORT="${PORT:-10000}"

sed -i "s/__PORT__/${PORT}/g" \
    /etc/nginx/sites-available/default

# Préparer les répertoires Laravel
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

# Préparer les fichiers publics
php artisan storage:link --force || true

# Mettre en cache la configuration
php artisan config:cache

# Compiler les vues Blade
php artisan view:cache

echo "Kourekama est pret."

# Démarrer PHP-FPM et Nginx
exec /usr/bin/supervisord -c /etc/supervisor/supervisord.conf
