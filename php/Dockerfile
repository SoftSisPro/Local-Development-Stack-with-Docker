FROM php:8.4-fpm

RUN apt-get update && apt-get install -y \
    git curl zip unzip nano \
    libpng-dev libonig-dev libxml2-dev libzip-dev libicu-dev \
    libjpeg62-turbo-dev libwebp-dev libfreetype6-dev \
    && docker-php-ext-configure intl \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install pdo_mysql mysqli mbstring exif pcntl bcmath gd zip intl calendar \
    && docker-php-ext-enable opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/custom.ini

RUN echo '#!/bin/bash\nphp artisan config:clear\nphp artisan cache:clear\nphp artisan route:clear\nphp artisan view:clear\nphp artisan optimize' \
    > /usr/local/bin/phpreset && chmod +x /usr/local/bin/phpreset

WORKDIR /var/www/html

EXPOSE 9000
