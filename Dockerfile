# syntax=docker/dockerfile:1

FROM composer:2 AS composer

FROM node:20-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json vite.config.js ./
COPY resources ./resources

RUN npm ci --ignore-scripts \
    && npm run build

FROM php:8.4-fpm-bookworm AS runtime

RUN php -r 'if (PHP_VERSION_ID < 80401) { fwrite(STDERR, "PHP >= 8.4.1 required\n"); exit(1); }'

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        build-essential \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libcurl4-openssl-dev \
        libcurl4 \
        libpq-dev \
        libpq5 \
        libzip-dev \
        libzip4 \
        nginx \
        supervisor \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install \
        bcmath \
        curl \
        gd \
        intl \
        mbstring \
        opcache \
        pdo_mysql \
        pdo_pgsql \
        pgsql \
        zip \
    && apt-get purge -y --auto-remove \
        build-essential \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libpng16-16 \
        libcurl4-openssl-dev \
        libpq-dev \
        libzip-dev \
    && apt-get install -y --no-install-recommends \
        libcurl4 \
        libfreetype6 \
        libicu72 \
        libjpeg62-turbo \
        libonig5 \
        libpng16-16 \
        libpq5 \
        libzip4 \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY . .

RUN composer install \
        --no-dev \
        --prefer-dist \
        --no-interaction \
        --optimize-autoloader \
    && php artisan storage:link \
    && rm -rf storage \
    && ln -s /tmp/storage storage

COPY --from=frontend /app/public/build ./public/build
COPY docker/nginx.conf /etc/nginx/sites-available/default
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/start.sh /usr/local/bin/start.sh

RUN chmod +x /usr/local/bin/start.sh \
    && chown -R www-data:www-data /var/www/html \
    && mkdir -p /var/www/html/bootstrap/cache

EXPOSE 80

CMD ["/usr/local/bin/start.sh"]
