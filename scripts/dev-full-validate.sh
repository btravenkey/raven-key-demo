#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "$ROOT_DIR"

ENV_FILE="${ENV_FILE:-.env.dev}"
RAVENKEY_ENV_FILE="$ENV_FILE"
export RAVENKEY_ENV_FILE

if [[ ! -f "$ENV_FILE" ]]; then
  echo "Missing env file: $ENV_FILE" >&2
  exit 1
fi

set -a
source "$ENV_FILE"
set +a

select_valid_refresh_backup() {
  local dir wp_sql omeka_sql wp_bytes omeka_bytes
  for dir in $(ls -1dt backups/dev-refresh-* 2>/dev/null || true); do
    wp_sql="${dir}/wordpress-dev-pre-refresh.sql"
    omeka_sql="${dir}/omeka-dev-pre-refresh.sql"
    [[ -f "$wp_sql" && -f "$omeka_sql" ]] || continue
    wp_bytes="$(wc -c < "$wp_sql" | tr -d ' ')"
    omeka_bytes="$(wc -c < "$omeka_sql" | tr -d ' ')"
    if [[ "$wp_bytes" =~ ^[0-9]+$ ]] && [[ "$omeka_bytes" =~ ^[0-9]+$ ]] && (( wp_bytes > 50000 )) && (( omeka_bytes > 50000 )); then
      echo "$dir"
      return 0
    fi
  done
  echo ""
}

select_live_snapshot_dir() {
  local preferred_tag preferred_dir dir
  preferred_tag="${PREFERRED_LIVE_SNAPSHOT_TAG:-20260408-170819}"
  preferred_dir="backups/live-snapshot-${preferred_tag}"
  if [[ -d "$preferred_dir" ]]; then
    echo "$preferred_dir"
    return 0
  fi

  for dir in $(ls -1dt backups/live-snapshot-* 2>/dev/null || true); do
    if compgen -G "${dir}/wordpress-*.sql.gz" >/dev/null \
      && compgen -G "${dir}/omeka-*.sql.gz" >/dev/null \
      && compgen -G "${dir}/wordpress-content-*.tar.gz" >/dev/null \
      && compgen -G "${dir}/omeka-content-*.tar.gz" >/dev/null; then
      echo "$dir"
      return 0
    fi
  done

  echo ""
}

LIVE_SNAPSHOT_DIR="$(select_live_snapshot_dir)"
LATEST_REFRESH_BACKUP="$(select_valid_refresh_backup)"
LATEST_OMEKA_FILES_BACKUP="$(ls -1dt backups/omeka-files-pre-sync-* 2>/dev/null | head -n1 || true)"

if [[ -n "$LIVE_SNAPSHOT_DIR" ]]; then
  DEFAULT_WORDPRESS_SQL_SRC="$(ls -1 "${LIVE_SNAPSHOT_DIR}"/wordpress-*.sql.gz | head -n1)"
  DEFAULT_OMEKA_SQL_SRC="$(ls -1 "${LIVE_SNAPSHOT_DIR}"/omeka-*.sql.gz | head -n1)"
  DEFAULT_WORDPRESS_UPLOADS_SRC="$(ls -1 "${LIVE_SNAPSHOT_DIR}"/wordpress-content-*.tar.gz | head -n1)"
  DEFAULT_OMEKA_FILES_SRC="$(ls -1 "${LIVE_SNAPSHOT_DIR}"/omeka-content-*.tar.gz | head -n1)"
else
  DEFAULT_WORDPRESS_SQL_SRC="${LATEST_REFRESH_BACKUP}/wordpress-dev-pre-refresh.sql"
  DEFAULT_OMEKA_SQL_SRC="${LATEST_REFRESH_BACKUP}/omeka-dev-pre-refresh.sql"
  DEFAULT_WORDPRESS_UPLOADS_SRC="${LATEST_REFRESH_BACKUP}/wordpress-uploads"
  DEFAULT_OMEKA_FILES_SRC="${LATEST_OMEKA_FILES_BACKUP}/files"
fi

WORDPRESS_SQL_SRC="${WORDPRESS_SQL_SRC:-$DEFAULT_WORDPRESS_SQL_SRC}"
OMEKA_SQL_SRC="${OMEKA_SQL_SRC:-$DEFAULT_OMEKA_SQL_SRC}"
WORDPRESS_UPLOADS_SRC="${WORDPRESS_UPLOADS_SRC:-$DEFAULT_WORDPRESS_UPLOADS_SRC}"
OMEKA_FILES_SRC="${OMEKA_FILES_SRC:-$DEFAULT_OMEKA_FILES_SRC}"

SOURCE_WORDPRESS_URL="${SOURCE_WORDPRESS_URL:-https://staging.ravenkey.org}"
SOURCE_OMEKA_URL="${SOURCE_OMEKA_URL:-https://archive-staging.ravenkey.org}"

require_path() {
  local p="$1"
  [[ -n "$p" && -e "$p" ]] || { echo "Missing required refresh input: $p" >&2; exit 1; }
}

require_path "$WORDPRESS_SQL_SRC"
require_path "$OMEKA_SQL_SRC"
require_path "$WORDPRESS_UPLOADS_SRC"
require_path "$OMEKA_FILES_SRC"

check_artifact_thresholds() {
  local wp_sql_bytes omeka_sql_bytes wp_upload_files omeka_files_count

  wp_sql_bytes="$(wc -c < "$WORDPRESS_SQL_SRC" | tr -d ' ')"
  omeka_sql_bytes="$(wc -c < "$OMEKA_SQL_SRC" | tr -d ' ')"

  if [[ "$wp_sql_bytes" =~ ^[0-9]+$ ]] && (( wp_sql_bytes < 50000 )); then
    echo "Refusing restore: WordPress SQL artifact appears too small (${wp_sql_bytes} bytes)." >&2
    exit 1
  fi
  if [[ "$omeka_sql_bytes" =~ ^[0-9]+$ ]] && (( omeka_sql_bytes < 50000 )); then
    echo "Refusing restore: Omeka SQL artifact appears too small (${omeka_sql_bytes} bytes)." >&2
    exit 1
  fi

  if [[ -d "$WORDPRESS_UPLOADS_SRC" ]]; then
    wp_upload_files="$(find "$WORDPRESS_UPLOADS_SRC" -type f | wc -l | tr -d ' ')"
  else
    wp_upload_files="$(tar -tzf "$WORDPRESS_UPLOADS_SRC" 2>/dev/null | wc -l | tr -d ' ')"
  fi

  if [[ -d "$OMEKA_FILES_SRC" ]]; then
    omeka_files_count="$(find "$OMEKA_FILES_SRC" -type f | wc -l | tr -d ' ')"
  else
    omeka_files_count="$(tar -tzf "$OMEKA_FILES_SRC" 2>/dev/null | wc -l | tr -d ' ')"
  fi

  if [[ "$wp_upload_files" =~ ^[0-9]+$ ]] && (( wp_upload_files < 1 )); then
    echo "Refusing restore: WordPress uploads artifact appears too small (${wp_upload_files} files)." >&2
    exit 1
  fi
  if [[ "$omeka_files_count" =~ ^[0-9]+$ ]] && (( omeka_files_count < 1 )); then
    echo "Refusing restore: Omeka files artifact appears too small (${omeka_files_count} files)." >&2
    exit 1
  fi
}

check_artifact_thresholds

echo "Using refresh sources:"
if [[ -n "$LIVE_SNAPSHOT_DIR" ]]; then
  echo "  SOURCE_MODE=official-live-snapshot"
  echo "  LIVE_SNAPSHOT_DIR=$LIVE_SNAPSHOT_DIR"
else
  echo "  SOURCE_MODE=legacy-dev-refresh"
fi
echo "  WORDPRESS_SQL_SRC=$WORDPRESS_SQL_SRC"
echo "  OMEKA_SQL_SRC=$OMEKA_SQL_SRC"
echo "  WORDPRESS_UPLOADS_SRC=$WORDPRESS_UPLOADS_SRC"
echo "  OMEKA_FILES_SRC=$OMEKA_FILES_SRC"

mkdir -p test-results

check_ports() {
  local wp_port omeka_port
  wp_port="${DEV_WORDPRESS_HTTP_PORT:-8090}"
  omeka_port="${DEV_OMEKA_HTTP_PORT:-8091}"

  if lsof -nPiTCP:"$wp_port" -sTCP:LISTEN | grep -v "com.docker" >/dev/null 2>&1; then
    echo "Port conflict detected on $wp_port" >&2
    lsof -nPiTCP:"$wp_port" -sTCP:LISTEN
    exit 1
  fi

  if lsof -nPiTCP:"$omeka_port" -sTCP:LISTEN | grep -v "com.docker" >/dev/null 2>&1; then
    echo "Port conflict detected on $omeka_port" >&2
    lsof -nPiTCP:"$omeka_port" -sTCP:LISTEN
    exit 1
  fi
}

run_cycle() {
  local cycle_name="$1"

  echo "=== [$cycle_name] Reset DEV ==="
  make dev-reset

  echo "=== [$cycle_name] Remove recreated runtime data directories ==="
  rm -rf wordpress/uploads/* omeka/files/*

  echo "=== [$cycle_name] Validate ports ==="
  check_ports

  echo "=== [$cycle_name] Rebuild application images ==="
  make dev-rebuild

  echo "=== [$cycle_name] Start DEV ==="
  make dev-up

  echo "=== [$cycle_name] Restore + mirror from staging URLs ==="
  ./scripts/refresh-dev-from-backup.sh \
    --env-file "$ENV_FILE" \
    --wordpress-sql "$WORDPRESS_SQL_SRC" \
    --omeka-sql "$OMEKA_SQL_SRC" \
    --wordpress-uploads "$WORDPRESS_UPLOADS_SRC" \
    --omeka-files "$OMEKA_FILES_SRC" \
    --replace-wordpress-uploads \
    --replace-omeka-files \
    --source-wordpress-url "$SOURCE_WORDPRESS_URL" \
    --source-omeka-url "$SOURCE_OMEKA_URL" \
    --yes

  echo "=== [$cycle_name] Backend + restore integrity verify ==="
  ./scripts/verify-dev-refresh.sh --env-file "$ENV_FILE" | tee "test-results/${cycle_name}-backend.txt"

  echo "=== [$cycle_name] Install e2e deps if missing ==="
  if [[ ! -d node_modules ]]; then
    npm install
  fi
  npx playwright install --with-deps chromium

  echo "=== [$cycle_name] Browser e2e ==="
  RAVENKEY_STRICT_OMEKA_MEDIA_CHECK="${RAVENKEY_STRICT_OMEKA_MEDIA_CHECK:-${CI:-0}}" \
    npm run test:e2e | tee "test-results/${cycle_name}-e2e.txt"
}

run_cycle cycle-1
run_cycle cycle-2

echo "=== Full DEV validation passed across both cycles ==="
