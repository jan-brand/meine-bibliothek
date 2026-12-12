FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package*.json ./
RUN npm install
COPY resources resources
COPY scripts scripts
COPY vite.config.js ./
RUN npm run build

FROM php:8.4-apache AS app
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev libxml2-dev libsqlite3-dev libzip-dev unzip \
    && docker-php-ext-install mbstring pdo_sqlite simplexml dom xml xmlwriter zip \
    && a2enmod rewrite \
    && sed -ri 's!/var/www/html!\${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && printf '<Directory /var/www/html/public>\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/library.conf \
    && a2enconf library && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && mkdir -p storage/app/private/data storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
COPY --from=assets /app/public/build public/build
COPY --from=assets /app/public/*.png public/
EXPOSE 80
