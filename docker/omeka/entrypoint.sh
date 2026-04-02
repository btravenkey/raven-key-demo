#!/bin/sh
set -eu

if [ -n "${DB_HOST:-}" ] && [ -n "${DB_USER:-}" ] && [ -n "${DB_PASSWORD:-}" ] && [ -n "${DB_NAME:-}" ] && [ -z "${OMEKA_DB_CONNECTION_URL:-}" ]; then
  export OMEKA_DB_CONNECTION_URL="mysql://${DB_USER}:${DB_PASSWORD}@${DB_HOST}/${DB_NAME}"
fi

if [ ! -f /var/www/html/config/database.ini ]; then
  cp /var/www/html/config/database.ini.dist /var/www/html/config/database.ini
fi

exec docker-php-entrypoint "$@"
