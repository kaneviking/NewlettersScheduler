FROM php:8.2-apache

RUN apt-get update -q && \
    docker-php-ext-install pdo pdo_mysql mysqli && \
    a2enmod headers rewrite

WORKDIR /var/www/html
