FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install gd pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY docker/site.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/hub.ini
COPY . /var/www/html
RUN chown -R www-data:www-data /var/www/html/var /var/www/html/public/uploads

CMD ["sh", "-c", "php bin/setup.php && exec apache2-foreground"]
