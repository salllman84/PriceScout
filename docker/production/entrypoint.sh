#!/bin/sh
set -eu

cd /var/www/html

PORT_VALUE="${PORT:-8080}"
sed "s/__PORT__/${PORT_VALUE}/g" /etc/nginx/templates/default.conf.template > /etc/nginx/http.d/default.conf

# Allow managed cloud MySQL CA certificates (e.g. Aiven) to be supplied via env var.
if [ -n "${MYSQL_SSL_CA_CERT:-}" ]; then
    printf '%s\n' "${MYSQL_SSL_CA_CERT}" > /tmp/mysql-ca.pem
    export MYSQL_ATTR_SSL_CA=/tmp/mysql-ca.pem
fi

php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

if [ "${SKIP_MIGRATIONS:-false}" != "true" ]; then
    php artisan migrate --force
    php artisan db:seed --class=StoreSeeder --force
    php artisan db:seed --class=SearchSynonymSeeder --force || true
    php artisan db:seed --class=AdminUserSeeder --force || true
    php artisan db:seed --class=DirectProductSeeder --force || true
fi

php artisan cache:forget pricescout:nav:departments || true
php artisan cache:forget pricescout:home:payload || true
php artisan cache:forget pricescout:site_settings || true
php artisan cache:forget pricescout:search_synonyms || true

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

exec /usr/bin/supervisord -c /etc/supervisord.conf
