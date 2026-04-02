#!/bin/sh
set -eu

if [ -n "${DB_HOST:-}" ] && [ -n "${DB_USER:-}" ] && [ -n "${DB_PASSWORD:-}" ] && [ -n "${DB_NAME:-}" ] && [ -z "${OMEKA_DB_CONNECTION_URL:-}" ]; then
  export OMEKA_DB_CONNECTION_URL="mysql://${DB_USER}:${DB_PASSWORD}@${DB_HOST}/${DB_NAME}"
fi

mkdir -p /var/www/html/config

if [ ! -f /var/www/html/config/database.ini ] && [ -f /var/www/html/config/database.ini.dist ]; then
  cp /var/www/html/config/database.ini.dist /var/www/html/config/database.ini
fi

write_database_ini() {
  host_value="${DB_HOST:-}"
  user_value="${DB_USER:-}"
  password_value="${DB_PASSWORD:-}"
  name_value="${DB_NAME:-}"

  [ -n "$host_value" ] || return 0
  [ -n "$user_value" ] || return 0
  [ -n "$name_value" ] || return 0

  host_name="$host_value"
  host_port=""
  case "$host_value" in
    *:*)
      host_name="${host_value%%:*}"
      host_port="${host_value##*:}"
      ;;
  esac

  {
    printf 'user     = "%s"\n' "$user_value"
    printf 'password = "%s"\n' "$password_value"
    printf 'dbname   = "%s"\n' "$name_value"
    printf 'host     = "%s"\n' "$host_name"
    if [ -n "$host_port" ]; then
      printf 'port     = %s\n' "$host_port"
    else
      printf ';port     = \n'
    fi
    printf ';unix_socket = \n'
    printf ';log_path = \n'
  } > /var/www/html/config/database.ini
}

if [ ! -s /var/www/html/config/database.ini ] || ! grep -Eq '^user[[:space:]]*=[[:space:]]*"[^"]+"' /var/www/html/config/database.ini || ! grep -Eq '^host[[:space:]]*=[[:space:]]*"[^"]+"' /var/www/html/config/database.ini; then
  write_database_ini
fi

exec docker-php-entrypoint "$@"
