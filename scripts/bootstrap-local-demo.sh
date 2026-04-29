#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "$ROOT_DIR"

usage() {
  cat <<'EOF'
Usage:
  scripts/bootstrap-local-demo.sh [--env-file .env.dev] [--skip-rebuild] [--skip-e2e] --yes

This script:
1. resets the local dev compose stack
2. rebuilds and restarts local Docker images
3. restores demo SQL/content from the latest committed live snapshot
4. rewrites URLs for localhost
5. runs backend verification
6. optionally runs Playwright end-to-end tests

It is destructive to local dev Docker volumes and local bind-mounted demo data.
EOF
}

ENV_FILE=".env.dev"
SKIP_REBUILD="false"
SKIP_E2E="false"
CONFIRM="false"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --env-file)
      ENV_FILE="$2"
      shift 2
      ;;
    --skip-rebuild)
      SKIP_REBUILD="true"
      shift
      ;;
    --skip-e2e)
      SKIP_E2E="true"
      shift
      ;;
    --yes)
      CONFIRM="true"
      shift
      ;;
    -h|--help)
      usage
      exit 0
      ;;
    *)
      echo "Unknown argument: $1" >&2
      usage
      exit 1
      ;;
  esac
done

[[ "$CONFIRM" == "true" ]] || {
  echo "Refusing destructive local demo bootstrap without --yes" >&2
  exit 1
}

[[ -f "$ENV_FILE" ]] || {
  echo "Missing env file: $ENV_FILE" >&2
  exit 1
}

set -a
source "$ENV_FILE"
set +a

select_live_snapshot_dir() {
  local preferred_tag preferred_dir dir
  preferred_tag="${PREFERRED_LIVE_SNAPSHOT_TAG:-20260414-214212}"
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

require_path() {
  local path="$1"
  [[ -n "$path" && -e "$path" ]] || {
    echo "Missing required artifact: $path" >&2
    exit 1
  }
}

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

backfill_missing_omeka_originals() {
  local missing_count=0 copied_count=0 unresolved_count=0
  local query_result storage_id extension target_path source_path backup_dir
  local backup_dirs=()

  while IFS= read -r backup_dir; do
    [[ -d "$backup_dir/omeka-files/original" ]] || continue
    backup_dirs+=("$backup_dir")
  done < <(ls -1dt backups/dev-refresh-* 2>/dev/null || true)

  if [[ "${#backup_dirs[@]}" -eq 0 ]]; then
    echo "No local dev-refresh Omeka file backup found for media backfill."
    return 0
  fi

  echo "Checking Omeka original media files for snapshot gaps ..."
  query_result="$(
    docker exec ravenkey-omeka-db-dev sh -lc \
      "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' -N -e \"SELECT storage_id, extension FROM media WHERE storage_id IS NOT NULL AND storage_id <> '' AND extension IS NOT NULL AND extension <> '';\" '${OMEKA_DB_NAME}'" \
      2>/dev/null || true
  )"

  [[ -n "$query_result" ]] || return 0

  while IFS=$'\t' read -r storage_id extension; do
    [[ -n "$storage_id" && -n "$extension" ]] || continue
    target_path="omeka/files/original/${storage_id}.${extension}"
    if [[ -f "$target_path" ]]; then
      continue
    fi

    missing_count=$((missing_count + 1))
    source_path=""
    for backup_dir in "${backup_dirs[@]}"; do
      source_path="$(find "$backup_dir/omeka-files/original" -maxdepth 1 -type f -name "${storage_id}.${extension}" | head -n1)"
      [[ -n "$source_path" ]] && break
    done
    if [[ -n "$source_path" && -f "$source_path" ]]; then
      cp -f "$source_path" "$target_path"
      copied_count=$((copied_count + 1))
      echo "Backfilled Omeka original: ${storage_id}.${extension}"
    else
      unresolved_count=$((unresolved_count + 1))
      echo "Missing Omeka original remains unresolved: ${storage_id}.${extension}" >&2
    fi
  done <<< "$query_result"

  if [[ "$missing_count" -eq 0 ]]; then
    echo "Omeka original media set is complete from the primary snapshot."
    return 0
  fi

  echo "Omeka media backfill summary: copied ${copied_count}, unresolved ${unresolved_count}."
}

LIVE_SNAPSHOT_DIR="$(select_live_snapshot_dir)"
[[ -n "$LIVE_SNAPSHOT_DIR" ]] || {
  echo "Could not find a committed live snapshot under backups/live-snapshot-*" >&2
  exit 1
}

WORDPRESS_SQL_SRC="$(ls -1 "${LIVE_SNAPSHOT_DIR}"/wordpress-*.sql.gz | head -n1)"
OMEKA_SQL_SRC="$(ls -1 "${LIVE_SNAPSHOT_DIR}"/omeka-*.sql.gz | head -n1)"
WORDPRESS_UPLOADS_SRC="$(ls -1 "${LIVE_SNAPSHOT_DIR}"/wordpress-content-*.tar.gz | head -n1)"
OMEKA_FILES_SRC="$(ls -1 "${LIVE_SNAPSHOT_DIR}"/omeka-content-*.tar.gz | head -n1)"

require_path "$WORDPRESS_SQL_SRC"
require_path "$OMEKA_SQL_SRC"
require_path "$WORDPRESS_UPLOADS_SRC"
require_path "$OMEKA_FILES_SRC"

echo "Using live snapshot: $LIVE_SNAPSHOT_DIR"
echo "WordPress URL: ${WORDPRESS_PUBLIC_URL:-http://localhost:8090}"
echo "Omeka URL: ${OMEKA_PUBLIC_URL:-http://localhost:8091}"

echo "=== Reset local dev stack ==="
make dev-reset DEV_ENV_FILE="$ENV_FILE"

echo "=== Clear local runtime content ==="
rm -rf wordpress/uploads/* omeka/files/*

echo "=== Validate local ports ==="
check_ports

if [[ "$SKIP_REBUILD" != "true" ]]; then
  echo "=== Rebuild local images ==="
  make dev-rebuild DEV_ENV_FILE="$ENV_FILE"
fi

echo "=== Start local dev stack ==="
make dev-up DEV_ENV_FILE="$ENV_FILE"

echo "=== Restore local demo content from snapshot ==="
./scripts/refresh-dev-from-backup.sh \
  --env-file "$ENV_FILE" \
  --wordpress-sql "$WORDPRESS_SQL_SRC" \
  --omeka-sql "$OMEKA_SQL_SRC" \
  --wordpress-uploads "$WORDPRESS_UPLOADS_SRC" \
  --omeka-files "$OMEKA_FILES_SRC" \
  --replace-wordpress-uploads \
  --replace-omeka-files \
  --skip-verify \
  --source-wordpress-url "https://www.ravenkey.org" \
  --source-omeka-url "https://archive.ravenkey.org" \
  --yes

echo "=== Backfill missing Omeka originals from local safety backups ==="
backfill_missing_omeka_originals

echo "=== Verify local stack ==="
./scripts/verify-dev-refresh.sh --env-file "$ENV_FILE"

if [[ "$SKIP_E2E" == "true" ]]; then
  echo "Skipped Playwright end-to-end tests."
  exit 0
fi

echo "=== Install Playwright deps if needed ==="
if [[ ! -d node_modules ]]; then
  npm install
fi
npx playwright install --with-deps chromium

echo "=== Run Playwright end-to-end tests ==="
RAVENKEY_STRICT_OMEKA_MEDIA_CHECK="${RAVENKEY_STRICT_OMEKA_MEDIA_CHECK:-${CI:-0}}" \
  RAVENKEY_ENV_FILE="$ENV_FILE" \
  npm run test:e2e
