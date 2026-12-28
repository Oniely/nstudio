FROM php:8.3-apache

RUN docker-php-ext-install mysqli pdo_mysql \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Render sets PORT; Apache expands ${PORT} from the environment at startup.
ENV PORT=80
RUN sed -ri 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-nstudio.ini"
COPY docker/apache.conf /etc/apache2/conf-enabled/zz-nstudio.conf

COPY . /var/www/html
RUN chown -R www-data:www-data /var/www/html/img/profile

EXPOSE 80
