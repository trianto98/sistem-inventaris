FROM php:8.3-fpm-bookworm AS backend
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libpq-dev libicu-dev libzip-dev libonig-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql intl zip mbstring gd bcmath opcache dom xml xmlwriter \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
    && mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
COPY docker/php.ini /usr/local/etc/php/conf.d/inventory.ini
COPY docker/entrypoint.sh /usr/local/bin/inventory-entrypoint
RUN chmod 755 /usr/local/bin/inventory-entrypoint
USER www-data
ENTRYPOINT ["/usr/local/bin/inventory-entrypoint"]
CMD ["php-fpm", "-F"]


FROM node:24-bookworm-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
COPY --from=backend /var/www/html/vendor ./vendor
RUN npm run build


FROM backend AS app
COPY --from=frontend /app/public/build /var/www/html/public/build

FROM nginx:stable-bookworm AS web
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
