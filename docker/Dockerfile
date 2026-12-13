# PHP 8.5 with Apache for HackTheNet.
# BASE_IMAGE can point to a registry mirror, e.g. mirror.gcr.io/library/php:8.5-apache
ARG BASE_IMAGE=php:8.5-apache
FROM ${BASE_IMAGE}
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpng-dev libjpeg-dev libfreetype6-dev libicu-dev \
 && docker-php-ext-configure gd --with-jpeg --with-freetype \
 && docker-php-ext-install -j$(nproc) pdo_mysql gd intl \
 && rm -rf /var/lib/apt/lists/*
COPY docker/php.ini /usr/local/etc/php/conf.d/htn.ini
COPY docker/entrypoint.sh /usr/local/bin/htn-entrypoint
RUN chmod +x /usr/local/bin/htn-entrypoint
ENTRYPOINT ["htn-entrypoint"]
CMD ["apache2-foreground"]
