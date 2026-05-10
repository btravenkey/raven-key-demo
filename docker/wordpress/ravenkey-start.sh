#!/usr/bin/env bash
# Copyright (c) 2026 RavenKey LLC. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey LLC
set -euo pipefail

require_expected_theme_seed() {
  local expected_theme="${WORDPRESS_DEFAULT_THEME:-ravenkey-theme-portal-next}"
  local bundled_theme_dir="/usr/src/wordpress/wp-content/themes/${expected_theme}"

  if [[ ! -d "${bundled_theme_dir}" ]]; then
    echo "Expected bundled WordPress theme seed is missing: ${bundled_theme_dir}" >&2
    exit 1
  fi
}

restore_wordpress_files() {
  require_expected_theme_seed
  mkdir -p /var/www/html/wp-content/plugins /var/www/html/wp-content/themes /var/www/html/wp-content/uploads

  if [[ ! -f /var/www/html/index.php || ! -f /var/www/html/wp-includes/version.php ]]; then
    echo "Restoring missing WordPress core files into /var/www/html ..."
    (
      cd /usr/src/wordpress
      tar --exclude='./wp-content' -cf - .
    ) | (
      cd /var/www/html
      tar xf -
    )
  fi

  echo "Syncing bundled plugins and themes ..."
  for content_dir in plugins themes; do
    mkdir -p "/var/www/html/wp-content/${content_dir}"
    (
      cd "/usr/src/wordpress/wp-content/${content_dir}"
      tar -cf - .
    ) | (
      cd "/var/www/html/wp-content/${content_dir}"
      tar xf -
    )
  done

  prune_wordpress_content plugins "${WORDPRESS_ALLOWED_PLUGINS:-index.php ravenkey-archive-bridge}"
  prune_wordpress_content themes "${WORDPRESS_ALLOWED_THEMES:-index.php ravenkey-theme-portal-next}"

  local expected_theme="${WORDPRESS_DEFAULT_THEME:-ravenkey-theme-portal-next}"
  if [[ ! -d "/var/www/html/wp-content/themes/${expected_theme}" ]]; then
    echo "Expected WordPress theme did not restore into the live content directory: ${expected_theme}" >&2
    exit 1
  fi

  if [[ ! -f /var/www/html/wp-config.php && -f /var/www/html/wp-config-docker.php ]]; then
    cp /var/www/html/wp-config-docker.php /var/www/html/wp-config.php
  fi

  chown -R www-data:www-data /var/www/html
}

prune_wordpress_content() {
  local content_dir="$1"
  local allowed_list="$2"
  local target_dir="/var/www/html/wp-content/${content_dir}"
  local entry
  local allowed=false

  [[ -d "${target_dir}" ]] || return 0

  echo "Pruning unexpected WordPress ${content_dir} ..."
  shopt -s nullglob dotglob
  for entry in "${target_dir}"/*; do
    local name
    name="$(basename "${entry}")"
    allowed=false
    for allowed_name in ${allowed_list}; do
      if [[ "${name}" == "${allowed_name}" ]]; then
        allowed=true
        break
      fi
    done
    if [[ "${allowed}" == false ]]; then
      rm -rf "${entry}"
    fi
  done
  shopt -u nullglob dotglob
}

restore_wordpress_files

apache2-foreground &
apache_pid=$!
loopback_proxy_pid=""

is_truthy() {
  local value
  value="$(echo "${1:-}" | tr '[:upper:]' '[:lower:]')"
  [[ "${value}" == "1" || "${value}" == "true" || "${value}" == "yes" || "${value}" == "on" ]]
}

should_enable_local_loopback_proxy() {
  local mode override public_url host_port host

  mode="$(echo "${RAVENKEY_DEPLOYMENT_MODE:-local}" | tr '[:upper:]' '[:lower:]')"
  override="$(echo "${RAVENKEY_ENABLE_LOCAL_LOOPBACK_PROXY:-auto}" | tr '[:upper:]' '[:lower:]')"

  if is_truthy "${override}"; then
    return 0
  fi
  if [[ "${override}" == "0" || "${override}" == "false" || "${override}" == "no" || "${override}" == "off" ]]; then
    return 1
  fi

  if [[ "${mode}" == "local" ]]; then
    return 0
  fi

  public_url="${WORDPRESS_PUBLIC_URL:-}"
  if [[ -z "${public_url}" ]]; then
    return 1
  fi

  host_port="$(echo "${public_url}" | sed -E 's#^[a-zA-Z][a-zA-Z0-9+.-]*://([^/]+).*$#\1#')"
  host="${host_port%%:*}"
  [[ "${host}" == "localhost" || "${host}" == "127.0.0.1" ]]
}

start_local_loopback_proxy() {
  # WordPress Site Health loopback/REST checks target WP_HOME (localhost:8090).
  # Inside this container Apache listens on 80, so expose a local proxy on 8090.
  if ! should_enable_local_loopback_proxy; then
    echo "Skipping local loopback proxy (mode=${RAVENKEY_DEPLOYMENT_MODE:-local}, override=${RAVENKEY_ENABLE_LOCAL_LOOPBACK_PROXY:-auto})."
    return
  fi

  if ! command -v socat >/dev/null 2>&1; then
    echo "Local loopback proxy requested but socat is unavailable."
    return
  fi

  echo "Starting local loopback proxy on 127.0.0.1:8090 -> 127.0.0.1:80 ..."
  socat TCP-LISTEN:8090,bind=127.0.0.1,reuseaddr,fork TCP:127.0.0.1:80 &
  loopback_proxy_pid=$!
}

start_local_loopback_proxy

cleanup() {
  if [[ -n "${loopback_proxy_pid}" ]] && kill -0 "${loopback_proxy_pid}" >/dev/null 2>&1; then
    kill "${loopback_proxy_pid}" >/dev/null 2>&1 || true
    wait "${loopback_proxy_pid}" >/dev/null 2>&1 || true
  fi
  if kill -0 "${apache_pid}" >/dev/null 2>&1; then
    kill "${apache_pid}" >/dev/null 2>&1 || true
    wait "${apache_pid}" >/dev/null 2>&1 || true
  fi
}

trap cleanup EXIT INT TERM

wait_for_wordpress() {
  local attempts=0
  until wp core is-installed --allow-root --path=/var/www/html >/dev/null 2>&1; do
    attempts=$((attempts + 1))
    if [[ "${attempts}" -ge 60 ]]; then
      echo "WordPress did not become ready for wp-cli checks in time." >&2
      return 1
    fi
    sleep 2
  done
}

ensure_default_theme() {
  local expected_theme="${WORDPRESS_DEFAULT_THEME:-ravenkey-theme-portal-next}"
  local active_theme

  if [[ ! -d "/var/www/html/wp-content/themes/${expected_theme}" ]]; then
    echo "Expected default theme is missing from the live WordPress themes directory: ${expected_theme}" >&2
    return 1
  fi

  active_theme="$(wp option get stylesheet --allow-root --path=/var/www/html 2>/dev/null || true)"
  if [[ -z "${active_theme}" ]]; then
    active_theme="$(wp option get template --allow-root --path=/var/www/html 2>/dev/null || true)"
  fi

  if [[ -z "${active_theme}" || ! -d "/var/www/html/wp-content/themes/${active_theme}" ]]; then
    echo "Activating fallback WordPress theme: ${expected_theme}"
    wp theme activate "${expected_theme}" --allow-root --path=/var/www/html >/dev/null 2>&1 || {
      echo "Unable to activate fallback theme ${expected_theme}." >&2
      return 1
    }
  fi
}

if wait_for_wordpress; then
  echo "Running automatic WordPress database upgrade check..."
  wp core update-db --allow-root --path=/var/www/html >/dev/null 2>&1 || {
    echo "Automatic WordPress database upgrade failed." >&2
  }
  ensure_default_theme || true
fi

wait "${apache_pid}"
