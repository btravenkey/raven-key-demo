#!/usr/bin/env bash
# Copyright (c) 2026 RavenKey LLC. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey LLC
set -euo pipefail

WP_PATH="${WORDPRESS_PATH:-/var/www/html}"
INTERVAL="${RAVENKEY_CRON_INTERVAL_SECONDS:-300}"
HARVESTER_LIMIT="${RAVENKEY_HARVESTER_QUEUE_LIMIT:-3}"

restore_wordpress_files() {
  mkdir -p "${WP_PATH}/wp-content/plugins" "${WP_PATH}/wp-content/themes" "${WP_PATH}/wp-content/uploads"

  if [[ ! -f "${WP_PATH}/index.php" || ! -f "${WP_PATH}/wp-includes/version.php" ]]; then
    echo "Cron runner restoring WordPress core into ${WP_PATH} ..."
    (
      cd /usr/src/wordpress
      tar --exclude='./wp-content' -cf - .
    ) | (
      cd "${WP_PATH}"
      tar xf -
    )
  fi

  echo "Cron runner syncing bundled plugins and themes ..."
  for content_dir in plugins themes; do
    mkdir -p "${WP_PATH}/wp-content/${content_dir}"
    (
      cd "/usr/src/wordpress/wp-content/${content_dir}"
      tar -cf - .
    ) | (
      cd "${WP_PATH}/wp-content/${content_dir}"
      tar xf -
    )
  done

  if [[ ! -f "${WP_PATH}/wp-config.php" && -f "${WP_PATH}/wp-config-docker.php" ]]; then
    cp "${WP_PATH}/wp-config-docker.php" "${WP_PATH}/wp-config.php"
  fi
}

wait_for_wordpress() {
  local attempts=0
  until wp core is-installed --allow-root --path="${WP_PATH}" >/dev/null 2>&1; do
    attempts=$((attempts + 1))
    if [[ "${attempts}" -ge 90 ]]; then
      echo "Cron runner could not reach an installed WordPress site." >&2
      return 1
    fi
    sleep 2
  done
}

run_once() {
  local now
  now="$(date -u +"%Y-%m-%dT%H:%M:%SZ")"
  echo "[${now}] Running due WordPress cron events ..."
  wp cron event run --due-now --allow-root --path="${WP_PATH}" || true
  echo "[${now}] Running RavenKey harvester queue ..."
  wp ravenkey harvester run-queue --limit="${HARVESTER_LIMIT}" --allow-root --path="${WP_PATH}" || true
}

restore_wordpress_files
wait_for_wordpress

if [[ "${RAVENKEY_CRON_RUN_ONCE:-0}" == "1" ]]; then
  run_once
  exit 0
fi

echo "RavenKey cron runner started. interval=${INTERVAL}s harvester_limit=${HARVESTER_LIMIT}"
while true; do
  run_once
  sleep "${INTERVAL}"
done
