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

sync_bundled_themes() {
  bundled_root="/opt/ravenkey/omeka-bundled-themes"
  target_root="/var/www/html/themes"

  [ -d "$bundled_root" ] || return 0

  mkdir -p "$target_root"
  echo "Syncing bundled Omeka themes ..."
  for theme_dir in "$bundled_root"/*; do
    [ -d "$theme_dir" ] || continue
    theme_name="$(basename "$theme_dir")"
    rm -rf "$target_root/$theme_name"
    cp -a "$theme_dir" "$target_root/$theme_name"
  done

  echo "Pruning unexpected Omeka themes ..."
  for theme_dir in "$target_root"/*; do
    [ -e "$theme_dir" ] || continue
    theme_name="$(basename "$theme_dir")"
    [ -d "$bundled_root/$theme_name" ] && continue
    rm -rf "$theme_dir"
  done
  chown -R www-data:www-data "$target_root"
}

sync_bundled_modules() {
  bundled_root="/opt/ravenkey/omeka-bundled-modules"
  target_root="/var/www/html/modules"

  [ -d "$bundled_root" ] || return 0

  mkdir -p "$target_root"
  echo "Syncing bundled Omeka modules ..."
  for module_dir in "$bundled_root"/*; do
    [ -d "$module_dir" ] || continue
    module_name="$(basename "$module_dir")"
    rm -rf "$target_root/$module_name"
    cp -a "$module_dir" "$target_root/$module_name"
  done
  chown -R www-data:www-data "$target_root"
}

sync_bundled_config() {
  bundled_root="/opt/ravenkey/omeka-bundled-config"
  target_root="/var/www/html/config"

  [ -d "$bundled_root" ] || return 0

  mkdir -p "$target_root"
  echo "Syncing bundled Omeka config ..."
  for config_file in "$bundled_root"/*; do
    [ -f "$config_file" ] || continue
    config_name="$(basename "$config_file")"
    [ "$config_name" = "database.ini" ] && continue
    cp -a "$config_file" "$target_root/$config_name"
  done
  chown -R www-data:www-data "$target_root"
}

wait_for_database() {
  if [ -z "${DB_HOST:-}" ] || [ -z "${DB_USER:-}" ] || [ -z "${DB_NAME:-}" ]; then
    return 0
  fi

  host_name="${DB_HOST%%:*}"
  host_port="${DB_HOST##*:}"
  if [ "$host_name" = "$host_port" ]; then
    host_port="3306"
  fi

  attempt=0
  until mysql \
    --protocol=TCP \
    --skip-ssl \
    -h"$host_name" \
    -P"$host_port" \
    -u"${DB_USER}" \
    "-p${DB_PASSWORD:-}" \
    -D"${DB_NAME}" \
    -e "SELECT 1" >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 30 ]; then
      echo "Database not ready after $attempt attempts; skipping Omeka site reconciliation." >&2
      return 0
    fi
    sleep 2
  done
}

reconcile_primary_site() {
  [ -x /usr/local/bin/omeka-reconcile-site.php ] || return 0
  wait_for_database
  echo "Reconciling primary Omeka site ..."
  php /usr/local/bin/omeka-reconcile-site.php || true
}

reconcile_required_modules() {
  [ -x /usr/local/bin/omeka-reconcile-modules.php ] || return 0
  wait_for_database
  echo "Reconciling required Omeka modules ..."
  php /usr/local/bin/omeka-reconcile-modules.php || true
}

if [ "${OMEKA_SYNC_BUNDLED_ASSETS:-1}" = "1" ]; then
  sync_bundled_themes
  sync_bundled_modules
  sync_bundled_config
else
  echo "Skipping bundled Omeka theme/module/config sync (OMEKA_SYNC_BUNDLED_ASSETS=${OMEKA_SYNC_BUNDLED_ASSETS:-0})."
fi
reconcile_primary_site
reconcile_required_modules

exec docker-php-entrypoint "$@"
