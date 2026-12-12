# AeroCare backend image: PHP 8.2 + Apache + MariaDB/MySQL driver.
# Build from the repository root; only backend/ is copied into the image.
# The web root is /var/www/html/public, so config.php, sql/ and docs/ stay
# outside the document root.
FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql \
 && a2enmod rewrite headers

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
 && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

COPY backend/ /var/www/html/
COPY backend/docker/entrypoint.sh /usr/local/bin/aerocare-entrypoint
RUN chmod +x /usr/local/bin/aerocare-entrypoint \
 && chown -R www-data:www-data /var/www/html

EXPOSE 80
ENTRYPOINT ["aerocare-entrypoint"]
