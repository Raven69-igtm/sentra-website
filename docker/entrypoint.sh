#!/usr/bin/env sh
set -e

mkdir -p \
    /var/www/html/storage/app/public \
    /var/www/html/storage/app/private \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache \
    /var/www/html/public/uploads

# Segarkan aset publik (Vite build, css, js) ke volume bersama Caddy tanpa menghapus uploads
if [ -d /opt/sentra-public ]; then
    cp -a /opt/sentra-public/. /var/www/html/public/
fi

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/public/uploads

if [ ! -L /var/www/html/public/storage ]; then
    php /var/www/html/artisan storage:link >/dev/null 2>&1 || true
fi

if [ ! -f /var/www/html/bootstrap/cache/packages.php ]; then
    php /var/www/html/artisan package:discover --ansi >/dev/null 2>&1 || true
    chown -R www-data:www-data /var/www/html/bootstrap/cache
fi

exec "$@"
