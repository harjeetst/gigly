#!/bin/sh
set -e
KEY_FILE=storage/app/.app_key
# A key is generated once into the shared volume so no secret lives in the repository.
if [ -z "$APP_KEY" ]; then
    if [ "$RUN_SETUP" = "1" ] && [ ! -s "$KEY_FILE" ]; then
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$KEY_FILE"
    fi
    while [ ! -s "$KEY_FILE" ]; do sleep 1; done
    APP_KEY=$(cat "$KEY_FILE")
    export APP_KEY
fi

if [ "$RUN_SETUP" = "1" ]; then
    rm -f storage/app/.ready
    php artisan gigly:storage-init
    php artisan migrate --force
    if [ ! -f storage/app/.seeded ]; then
        php artisan db:seed --force
        touch storage/app/.seeded
    fi
    php artisan gigly:search-sync || echo "search sync failed; run: php artisan gigly:search-sync"
    chown -R www-data:www-data storage
    touch storage/app/.ready
fi

if [ "$1" = "php-fpm" ]; then
    # php-fpm drops privileges itself and must see APP_KEY.
    exec "$@"
fi
exec su -s /bin/sh www-data -c "exec $*"
