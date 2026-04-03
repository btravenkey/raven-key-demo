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

  if [[ ! -f /var/www/html/wp-config.php && -f /var/www/html/wp-config-docker.php ]]; then
    cp /var/www/html/wp-config-docker.php /var/www/html/wp-config.php
  fi

  chown -R www-data:www-data /var/www/html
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
