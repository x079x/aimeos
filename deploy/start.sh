#!/bin/sh
set -eu
cd /var/www/html
export APP_ENV=production APP_DEBUG=false
if [ -z "${APP_KEY:-}" ]; then
  [ -d /data ] || { echo "Persistent volume required"; exit 1; }
  if [ ! -s /data/.app-key ]; then
    (umask 077; php -r 'echo "base64:".base64_encode(random_bytes(32));' > /data/.app-key)
  fi
  export APP_KEY="$(cat /data/.app-key)"
fi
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
php artisan mawkeb:locale
if [ "${RAILWAY_ENVIRONMENT_NAME:-}" = staging ]; then
  php artisan mawkeb:demo-catalog || echo 'WARNING: Demo catalog seed failed; starting web service anyway'
fi
if [ -n "${AIMEOS_ADMIN_EMAIL:-}" ] && [ -n "${AIMEOS_ADMIN_PASSWORD:-}" ]; then
  php artisan aimeos:account "$AIMEOS_ADMIN_EMAIL" --password="$AIMEOS_ADMIN_PASSWORD" --super --admin
fi
sed -i "s/^Listen 80$/Listen ${PORT:-80}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT:-80}>/" /etc/apache2/sites-available/000-default.conf
# Ensure only the PHP-compatible MPM is loaded at runtime.
rm -f /etc/apache2/mods-enabled/mpm_event.load /etc/apache2/mods-enabled/mpm_event.conf /etc/apache2/mods-enabled/mpm_worker.load /etc/apache2/mods-enabled/mpm_worker.conf
a2enmod mpm_prefork
php deploy/runtime-check.php || echo 'WARNING: MawkeB runtime verification failed; see deployment logs'
apache2ctl configtest
(php deploy/http-check.php || echo 'WARNING: MawkeB HTTP verification failed') &
exec apache2-foreground
