FROM php:8.2-apache

# PDO MySQL driver + the Apache modules .htaccess relies on
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers expires

# Allow .htaccess overrides and send "/" to the app, which expects to live at /SideKick
RUN printf '%s\n' \
    '<Directory /var/www/html/>' \
    '    AllowOverride All' \
    '    Require all granted' \
    '</Directory>' \
    'RedirectMatch 302 ^/$ /SideKick/' \
    > /etc/apache2/conf-available/sidekick.conf \
 && a2enconf sidekick

COPY docker/php.ini /usr/local/etc/php/conf.d/sidekick.ini

# Sessions live outside the source tree in the container
RUN mkdir -p /var/lib/php/sessions && chown www-data:www-data /var/lib/php/sessions

COPY . /var/www/html/SideKick
RUN mkdir -p /var/www/html/SideKick/logs \
 && chown -R www-data:www-data /var/www/html/SideKick/logs
