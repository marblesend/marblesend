# MarbleSend Community: PHP 8.2 with Apache. The application is copied into the volume mounted at /var/www/html the first
# time the container starts, so an in-app update or an edition upgrade lives on that volume and survives re-creating the
# container.
FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev libicu-dev \
    && docker-php-ext-install pdo_mysql zip intl \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory ${APACHE_DOCUMENT_ROOT}>\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/marblesend.conf \
    && a2enconf marblesend

COPY app /usr/src/marblesend/app
COPY public /usr/src/marblesend/public
COPY migrations /usr/src/marblesend/migrations
COPY vendor-lite /usr/src/marblesend/vendor-lite
COPY storage /usr/src/marblesend/storage
COPY tools /usr/src/marblesend/tools
COPY worker.php migrate.php .htaccess DEPLOYMENT.md LICENSE NOTICE.md TRADEMARK.md /usr/src/marblesend/
RUN printf '%s\n' \
        '#!/bin/sh' \
        'set -e' \
        'if [ ! -f /var/www/html/app/version.php ]; then' \
        '  cp -a /usr/src/marblesend/. /var/www/html/' \
        '  chown -R www-data:www-data /var/www/html' \
        'fi' \
        'exec docker-php-entrypoint "$@"' \
        > /usr/local/bin/marblesend-entrypoint \
    && chmod +x /usr/local/bin/marblesend-entrypoint

WORKDIR /var/www/html
ENTRYPOINT ["marblesend-entrypoint"]
CMD ["apache2-foreground"]
