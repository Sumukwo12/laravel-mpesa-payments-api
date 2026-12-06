FROM php:8.3-cli-alpine

RUN apk add --no-cache libzip-dev postgresql-dev sqlite-dev \
    && docker-php-ext-install pdo_mysql pdo_pgsql pdo_sqlite zip pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data

EXPOSE 8000

# Simple single-process server for demos. Use php-fpm + nginx (or Octane) in production.
CMD ["sh", "-c", "php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=8000"]
