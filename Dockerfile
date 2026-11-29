FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    libicu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libonig-dev \
    libcurl4-openssl-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mysqli mbstring curl gd intl zip opcache \
    && a2enmod rewrite headers expires \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && rm -rf /var/lib/apt/lists/*

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY . /var/www/fixer
WORKDIR /var/www/fixer
RUN chown -R www-data:www-data /var/www/fixer/storage \
    && find /var/www/fixer -type d -exec chmod 755 {} \; \
    && find /var/www/fixer/storage -type d -exec chmod 775 {} \; \
    && find /var/www/fixer/storage -type f -exec chmod 664 {} \;

COPY docker/web-entrypoint.sh /usr/local/bin/fixer-entrypoint
# sed elimina un posible CR si el script llegó con finales de línea de Windows.
RUN sed -i 's/\r$//' /usr/local/bin/fixer-entrypoint && chmod 755 /usr/local/bin/fixer-entrypoint

ENV APACHE_DOCUMENT_ROOT=/var/www/fixer/public
EXPOSE 80
ENTRYPOINT ["fixer-entrypoint"]
CMD ["apache2-foreground"]
