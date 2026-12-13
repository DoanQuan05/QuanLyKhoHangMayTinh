# Stage 1: Build Frontend assets với Vite
FROM node:20-alpine AS frontend
WORKDIR /app
COPY package*.json vite.config.js ./
COPY resources ./resources
RUN npm install --no-audit --no-fund && npm run build

# Stage 2: Runtime PHP 8.4 + Apache cho Laravel
FROM php:8.4-apache

# Cài đặt các thư viện hệ thống và PHP extensions cần thiết
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libsqlite3-dev \
    libzip-dev \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    && docker-php-ext-install \
    pdo_sqlite \
    pdo_mysql \
    mbstring \
    zip \
    bcmath \
    gd \
    xml \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Cấu hình Apache DocumentRoot trỏ vào thư mục public/ của Laravel
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Cài đặt Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy mã nguồn và tài nguyên đã build từ Stage 1
COPY . .
COPY --from=frontend /app/public/build ./public/build

# Cài đặt thư viện PHP cho môi trường production
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Chuẩn bị file SQLite mặc định và cấp quyền cho storage, bootstrap/cache
RUN mkdir -p database storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
    && touch database/database.sqlite \
    && chown -R www-data:www-data storage bootstrap/cache database \
    && chmod -R 775 storage bootstrap/cache database

EXPOSE 80
