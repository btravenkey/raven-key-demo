#!/usr/bin/env bash
set -euo pipefail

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
