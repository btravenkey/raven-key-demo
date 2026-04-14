#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "$ROOT_DIR"

usage() {
  cat <<'USAGE'
Usage:
  scripts/sync-omeka-files-from-backup.sh \
    --omeka-files /path/to/omeka-files.tar.gz|/path/to/files-dir \
    [--env-file .env.dev] \
    [--replace] \
    --yes

By default this script merges backup files into local dev omeka/files.
Use --replace to fully replace local omeka/files.
USAGE
}

OMEKA_FILES_SRC=""
ENV_FILE=".env.dev"
CONFIRM="false"
REPLACE_MODE="false"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --omeka-files)
      OMEKA_FILES_SRC="$2"
      shift 2
      ;;
    --env-file)
      ENV_FILE="$2"
      shift 2
      ;;
    --yes)
      CONFIRM="true"
      shift
      ;;
    --replace)
      REPLACE_MODE="true"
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

[[ "$CONFIRM" == "true" ]] || { echo "Refusing file replacement without --yes" >&2; exit 1; }
[[ -n "$OMEKA_FILES_SRC" ]] || { echo "Missing --omeka-files input" >&2; usage; exit 1; }
[[ -e "$OMEKA_FILES_SRC" ]] || { echo "Missing file/path: $OMEKA_FILES_SRC" >&2; exit 1; }
[[ -f "$ENV_FILE" ]] || { echo "Missing env file: $ENV_FILE" >&2; exit 1; }

mkdir -p omeka/files

docker compose --env-file "$ENV_FILE" -f docker/docker-compose.dev.yml up -d omeka >/dev/null

docker ps --format '{{.Names}}' | grep -qx 'ravenkey-omeka-dev' || { echo "Container not running: ravenkey-omeka-dev" >&2; exit 1; }

TIMESTAMP="$(date -u +%Y%m%d-%H%M%S)"
BACKUP_DIR="backups/omeka-files-pre-sync-${TIMESTAMP}"
mkdir -p "$BACKUP_DIR"

echo "Creating pre-sync backup: $BACKUP_DIR ..."
rsync -a omeka/files/ "$BACKUP_DIR/files/"

extract_sync_path() {
  local src="$1"
  local destination="$2"

  mkdir -p "$destination"

  if [[ -d "$src" ]]; then
    if [[ "$REPLACE_MODE" == "true" ]]; then
      rsync -a --delete "$src"/ "$destination"/
    else
      rsync -a "$src"/ "$destination"/
    fi
    return 0
  fi

  local tmpdir
  tmpdir="$(mktemp -d)"
  tar -xzf "$src" -C "$tmpdir"

  local candidate=""
  for path in \
    "$tmpdir/files" \
    "$tmpdir/var/www/html/files"; do
    if [[ -d "$path" ]]; then
      candidate="$path"
      break
    fi
  done

  if [[ -z "$candidate" ]]; then
    echo "Could not locate expected files directory in archive: $src" >&2
    rm -rf "$tmpdir"
    exit 1
  fi

  if [[ "$REPLACE_MODE" == "true" ]]; then
    rsync -a --delete "$candidate"/ "$destination"/
  else
    rsync -a "$candidate"/ "$destination"/
  fi
  rm -rf "$tmpdir"
}

echo "Syncing omeka/files from backup source ..."
extract_sync_path "$OMEKA_FILES_SRC" "omeka/files"

echo "Restarting Omeka app container ..."
docker compose --env-file "$ENV_FILE" -f docker/docker-compose.dev.yml restart omeka >/dev/null
docker compose --env-file "$ENV_FILE" -f docker/docker-compose.dev.yml restart caddy >/dev/null

cat <<DONE
Omeka files sync complete.
Pre-sync backup: $BACKUP_DIR

Running verification:
DONE

./scripts/verify-dev-refresh.sh --env-file "$ENV_FILE"
