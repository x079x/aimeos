#!/bin/sh
set -eu
cd /var/www/html
export APP_ENV=production APP_DEBUG=false
: "${APP_KEY:?Set a persistent Laravel APP_KEY in Railway variables}"
: "${DB_HOST:?Database configuration required}"
if [ -d /data ]; then
  mkdir -p /data/media
  if [ ! -L public/aimeos ]; then
    cp -an public/aimeos/. /data/media/
    rm -rf public/aimeos
    ln -s /data/media public/aimeos
  fi
  chown -R www-data:www-data /data/media
fi
i=0
until php artisan migrate --force; do
  i=$((i+1)); [ "$i" -lt 15 ] || exit 1
  sleep 5
done
php artisan aimeos:setup
if [ -n "${AIMEOS_ADMIN_EMAIL:-}" ] && [ -n "${AIMEOS_ADMIN_PASSWORD:-}" ]; then
  php artisan aimeos:account "$AIMEOS_ADMIN_EMAIL" --password="$AIMEOS_ADMIN_PASSWORD" --super --admin
fi
sed -i "s/^Listen 80$/Listen ${PORT:-80}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT:-80}>/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
