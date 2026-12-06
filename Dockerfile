FROM php:8.4-cli

RUN apt-get update && apt-get install -y \
    git unzip libzip-dev libonig-dev nodejs npm \
    && docker-php-ext-install mbstring zip

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --optimize-autoloader \
    && npm install \
    && npm run build

CMD php artisan serve --host=0.0.0.0 --port=${PORT:-8001}