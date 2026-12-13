#!/bin/sh
# The game writes sessions, registrations and caches below data/.
set -e
if [ -d /var/www/html/data ]; then
  chown -R www-data:www-data /var/www/html/data 2>/dev/null || chmod -R a+rwX /var/www/html/data
fi
exec docker-php-entrypoint "$@"
