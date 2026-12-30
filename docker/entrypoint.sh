#!/bin/sh
set -eu

export PORT="${PORT:-8080}"

envsubst '${PORT}' < /etc/nginx/nginx.conf.template > /tmp/nginx.conf

php artisan config:cache
php artisan route:cache

exec "$@"
