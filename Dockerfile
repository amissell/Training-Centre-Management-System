# PHP runtime and extensions used by Laravel and the MySQL driver.
FROM php:8.3-fpm-bookworm AS php-runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu72 libzip4 libicu-dev libzip-dev unzip \
    && docker-php-ext-install -j"$(nproc)" bcmath intl opcache pdo_mysql zip \
    && apt-get purge -y --auto-remove libicu-dev libzip-dev \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

# Resolve PHP dependencies in a build stage; no .env or runtime credentials are copied.
FROM php-runtime AS php-dependencies
COPY --from=composer:2.8.6 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist --optimize-autoloader

# Test dependencies stay in a separate image target and are never copied into app.
FROM php-runtime AS php-test-dependencies
COPY --from=composer:2.8.6 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --prefer-dist --optimize-autoloader

# Compile production Vite assets in a separate Node stage.
FROM node:24.11.1-alpine3.22 AS frontend-assets
WORKDIR /var/www/html
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

# PHP-FPM application image.
FROM php-runtime AS app
COPY --chown=www-data:www-data . .
COPY --from=php-dependencies --chown=www-data:www-data /var/www/html/vendor ./vendor
COPY --from=frontend-assets --chown=www-data:www-data /var/www/html/public/build ./public/build
COPY docker/php/zz-tcms.ini /usr/local/etc/php/conf.d/zz-tcms.ini
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover --ansi --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data
EXPOSE 9000
CMD ["php-fpm", "-F"]

# PHPUnit runner with dev dependencies; this target receives credentials only at runtime.
FROM php-runtime AS test
COPY --chown=www-data:www-data . .
COPY --from=php-test-dependencies --chown=www-data:www-data /var/www/html/vendor ./vendor
COPY docker/php/zz-tcms.ini /usr/local/etc/php/conf.d/zz-tcms.ini
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && php artisan package:discover --ansi --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
CMD ["./vendor/bin/phpunit"]

# Immutable production app: disable timestamp checks after the image is built.
FROM app AS app-production
COPY --chown=www-data:www-data docker/php/zz-production.ini /usr/local/etc/php/conf.d/zzz-production.ini

# Nginx serves the public assets built into the matching production image.
FROM nginx:1.28.0-alpine AS nginx-production
COPY --from=app /var/www/html/public /var/www/html/public
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf

# Development Vite service. The node_modules volume is seeded from this image.
FROM node:24.11.1-alpine3.22 AS frontend-dev
WORKDIR /var/www/html
COPY --chown=node:node package.json package-lock.json ./
RUN npm ci
COPY --chown=node:node resources ./resources
COPY --chown=node:node vite.config.js ./
RUN chown -R node:node node_modules
USER node
EXPOSE 5173
CMD ["npm", "run", "dev", "--", "--host", "0.0.0.0"]
