FROM php:8.2-fpm AS php
RUN docker-php-ext-install pdo_mysql \
    && apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /srv/litephp
COPY . .
RUN chown www-data:www-data storage && chmod 0700 storage
COPY docker/php.ini /usr/local/etc/php/conf.d/litephp.ini

FROM nginx:alpine AS web
COPY public/ /srv/litephp/public/
COPY nginx.conf.example /etc/nginx/conf.d/default.conf
RUN sed -i 's/127.0.0.1:9000/php:9000/' /etc/nginx/conf.d/default.conf
