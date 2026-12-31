# syntax=docker/dockerfile:1
# Locked JS and PHP development tools are not shipped in the runtime.
FROM node:22-bookworm-slim AS assets
WORKDIR /build
COPY package.json package-lock.json ./
# The upstream lock pairs sass-loader 8 (webpack 4 peer) with webpack 5.
# Build both source entrypoints directly with the *locked* compilers; do not let
# Mix mutate the lockfile or fetch a loader at build time.
RUN npm ci --legacy-peer-deps --no-audit --no-fund
COPY resources/js ./resources/js
COPY resources/sass ./resources/sass
COPY docker/build-assets.cjs ./docker/build-assets.cjs
RUN node docker/build-assets.cjs

FROM php:8.2-apache-bookworm AS php-base
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev; \
    docker-php-ext-configure gd --with-jpeg --with-freetype; \
    docker-php-ext-install -j2 gd pdo_mysql bcmath zip exif; \
    rm -rf /var/lib/apt/lists/*; \
    a2enmod rewrite; cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

FROM composer:2 AS composer-bin
FROM php-base AS dependencies
WORKDIR /var/www/html
COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --no-autoloader
COPY app ./app
COPY database ./database
RUN COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --optimize --no-scripts --no-interaction \
    && composer check-platform-reqs --no-dev

FROM php-base AS runtime
WORKDIR /var/www/html
ENV APP_ENV=production APP_DEBUG=false APP_LOCALE=zh_CN
COPY app ./app
COPY bootstrap ./bootstrap
COPY config ./config
COPY database ./database
COPY lang ./lang
COPY public ./public
COPY resources/views ./resources/views
COPY routes ./routes
COPY artisan composer.json composer.lock ./
COPY storage/app/public/samora-erp.svg ./storage/app/public/samora-erp.svg
COPY docker/baseline.php docker/create-admin.php ./docker/
COPY --from=dependencies /var/www/html/vendor ./vendor
COPY --from=assets /build/public/ ./public/
COPY apache-config.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/samora-entrypoint
RUN chmod 0755 /usr/local/bin/samora-entrypoint; \
    mkdir -p bootstrap/cache storage/app/private storage/app/public storage/logs \
      storage/framework/sessions storage/framework/views storage/framework/cache/data; \
    php artisan package:discover --ansi; \
    ln -s ../storage/app/public public/storage; \
    chown -R www-data:www-data storage bootstrap/cache
EXPOSE 80
ENTRYPOINT ["samora-entrypoint"]
CMD ["apache2-foreground"]
