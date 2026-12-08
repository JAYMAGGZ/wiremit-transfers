# Small official PHP 8.5 image on Alpine Linux
FROM php:8.5-cli-alpine

# PHP extensions the app needs: pdo_pgsql (Postgres) and bcmath (exact money maths)
RUN apk add --no-cache libpq \
    && apk add --no-cache --virtual .build-deps postgresql-dev \
    && docker-php-ext-install pdo_pgsql bcmath \
    && apk del .build-deps

# Copy the Composer binary from the official Composer image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Install dependencies first, so this layer is cached until composer files change
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Then copy the application code
COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache

# Don't run as root
USER www-data

EXPOSE 8000

# Use APP_KEY if provided, otherwise generate one at start-up (never committed to Git)
CMD ["sh", "-c", "export APP_KEY=${APP_KEY:-$(php artisan key:generate --show)} && exec php artisan serve --host=0.0.0.0 --port=8000"]