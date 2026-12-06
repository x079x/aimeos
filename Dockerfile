FROM node:22-bookworm AS assets
WORKDIR /app
COPY . .
RUN npm install --no-audit --no-fund && npm run build

FROM php:8.5-apache
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev libpq-dev libpng-dev libjpeg-dev libwebp-dev libfreetype6-dev libonig-dev libxml2-dev && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp && docker-php-ext-install -j2 gd intl zip pdo_pgsql pdo_mysql mbstring bcmath && php -r 'if (!function_exists("imagewebp")) exit(1);' && a2dismod mpm_event mpm_worker && a2enmod mpm_prefork rewrite headers && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
COPY --from=assets /app/public/build ./public/build
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN find app config routes database -type f -name '*.php' -print0 | xargs -0 -n 1 php -l
RUN php -r 'require "app/Support/DeliveryRegion.php"; if (App\\Support\\DeliveryRegion::code("PS", "NAB") !== "mawkeb-westbank" || App\\Support\\DeliveryRegion::code("IL", "JERUSALEM") !== "mawkeb-jerusalem" || App\\Support\\DeliveryRegion::code("IL", "HAIFA") !== "mawkeb-interior" || App\\Support\\DeliveryRegion::code("PS", "HAIFA") !== null) exit(1);'
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/tmp bootstrap/cache public/aimeos && php artisan package:discover && php artisan vendor:publish --tag=public --force && chown -R www-data:www-data storage bootstrap/cache public/aimeos
RUN sed -i 's|/var/www/html|/var/www/html/public|g' /etc/apache2/sites-available/000-default.conf && printf '<Directory /var/www/html/public>\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/mawkeb.conf && a2enconf mawkeb
COPY deploy/start.sh /usr/local/bin/mawkeb-start
RUN chmod +x /usr/local/bin/mawkeb-start
EXPOSE 80
CMD ["/usr/local/bin/mawkeb-start"]
