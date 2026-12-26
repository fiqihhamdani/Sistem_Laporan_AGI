FROM composer:2 AS composer
FROM php:8.4-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends libreoffice-writer libreoffice-calc fonts-liberation unzip \
    && rm -rf /var/lib/apt/lists/*
RUN docker-php-ext-install pdo_mysql
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
RUN printf 'upload_max_filesize=25M\npost_max_size=80M\n' > /usr/local/etc/php/conf.d/agi-upload.ini
WORKDIR /app
