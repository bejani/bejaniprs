FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates libonig-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install mbstring pdo_mysql \
    && a2enmod rewrite headers \
    && sed -i 's/^Listen 80$/Listen 3000/' /etc/apache2/ports.conf

COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY . /var/www/html/
COPY docker/000-default.conf /etc/apache2/sites-available/000-default.conf

RUN mkdir -p /var/www/html/storage/uploads \
    && chown -R www-data:www-data /var/www/html/storage \
    && chmod 0750 /var/www/html/storage /var/www/html/storage/uploads

ENV PORT=3000
ENV APP_STORAGE_PATH=/var/www/html/storage/uploads
EXPOSE 3000
CMD ["apache2-foreground"]
