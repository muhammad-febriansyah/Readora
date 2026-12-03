#!/bin/sh
set -e

# Cache config, routes, and views from the environment of this container.
if [ "$(id -u)" = "0" ]; then
    runuser -u www-data -- php artisan optimize
else
    php artisan optimize
fi

exec "$@"
