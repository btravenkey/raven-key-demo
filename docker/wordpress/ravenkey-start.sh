#!/usr/bin/env bash
set -euo pipefail

restore_wordpress_files() {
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

  echo "Ensuring bundled plugins and themes exist without overwriting local bind-mounted edits ..."
  for content_dir in plugins themes; do
    mkdir -p "/var/www/html/wp-content/${content_dir}"
    shopt -s nullglob dotglob
    for src_entry in "/usr/src/wordpress/wp-content/${content_dir}"/*; do
      entry_name="$(basename "${src_entry}")"
      dest_entry="/var/www/html/wp-content/${content_dir}/${entry_name}"
      if [[ -e "${dest_entry}" ]]; then
        continue
      fi
      cp -a "${src_entry}" "${dest_entry}"
    done
    shopt -u nullglob dotglob
  done

  if [[ "${WORDPRESS_PRUNE_CONTENT:-1}" == "1" ]]; then
    prune_wordpress_content plugins "${WORDPRESS_ALLOWED_PLUGINS:-index.php ravenkey-archive-bridge ravenkey-omeka-bridge}"
    prune_wordpress_content themes "${WORDPRESS_ALLOWED_THEMES:-index.php ravenkey-theme-portal-pro ravenkey-theme-portal-ember ravenkey-theme-portal-forest ravenkey-theme-portal-institutional}"
  else
    echo "Skipping WordPress content pruning (WORDPRESS_PRUNE_CONTENT=${WORDPRESS_PRUNE_CONTENT:-0})."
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

cleanup() {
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

if wait_for_wordpress; then
  echo "Running automatic WordPress database upgrade check..."
  wp core update-db --allow-root --path=/var/www/html >/dev/null 2>&1 || {
    echo "Automatic WordPress database upgrade failed." >&2
  }
fi

wait "${apache_pid}"
