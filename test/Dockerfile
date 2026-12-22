FROM php:8.5-apache
RUN docker-php-ext-install pdo_mysql && a2enmod rewrite
COPY apache.conf /etc/apache2/sites-available/000-default.conf
RUN echo 'Listen 81' >> /etc/apache2/ports.conf
