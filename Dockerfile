FROM php:8.4-apache AS extensions
RUN docker-php-ext-install pdo_mysql

FROM php:8.4-apache
COPY --from=extensions /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
RUN docker-php-ext-enable pdo_mysql \
 && php -r 'exit(extension_loaded("mbstring") && extension_loaded("curl") ? 0 : 1);' \
 && a2enmod rewrite headers \
 && sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
 && sed -i 's/*:80>/*:8080>/' /etc/apache2/sites-available/000-default.conf \
 && install -d -o www-data -g www-data /var/run/apache2 /var/lock/apache2 /var/www/html/pediatric-clinic/assets/uploads
COPY docker/clinic.conf /etc/apache2/conf-enabled/clinic.conf
WORKDIR /var/www/html/pediatric-clinic
COPY .htaccess index.php 404.php ./
COPY admin/ admin/
COPY api/ api/
COPY assets/ assets/
COPY auth/ auth/
COPY doctor/ doctor/
COPY includes/ includes/
COPY parent/ parent/
USER www-data
EXPOSE 8080
