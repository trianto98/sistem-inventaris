#!/bin/sh
set -eu
mkdir -p storage/app/private storage/framework/cache/data storage/framework/views storage/framework/sessions storage/logs
php artisan config:cache
php artisan view:cache
exec "$@"
