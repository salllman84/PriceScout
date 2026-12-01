# Stage 1: Build Tailwind CSS & Vite frontend bundle
FROM node:20-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json vite.config.js ./
RUN npm ci

COPY resources/ resources/
RUN npm run build

# Stage 2: Production PHP 8.4-FPM + Nginx + Supervisor image
FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
    ca-certificates \
    curl-dev \
    libxml2-dev \
    libzip-dev \
    nginx \
    oniguruma-dev \
    supervisor \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring xml dom curl zip opcache \
    && mkdir -p /run/nginx /etc/nginx/templates

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/production/opcache.ini /usr/local/etc/php/conf.d/opcache.ini

WORKDIR /var/www/html

COPY composer.json composer.lock ./
COPY . .
COPY --from=frontend /app/public/build ./public/build

RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress \
    && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/production/nginx.conf.template /etc/nginx/templates/default.conf.template
COPY docker/production/supervisord.conf /etc/supervisord.conf
COPY docker/production/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
