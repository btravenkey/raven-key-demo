#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "$ROOT_DIR"

usage() {
  cat <<'EOF'
Usage:
  scripts/refresh-dev-from-backup.sh \
    --wordpress-sql /path/to/wordpress.sql.gz \
    --omeka-sql /path/to/omeka.sql.gz \
    --wordpress-uploads /path/to/wordpress-content.tar.gz \
    --omeka-files /path/to/omeka-content.tar.gz \
    [--env-file .env.dev] \
    [--source-wordpress-url https://www.ravenkey.org] \
    [--source-omeka-url https://archive.ravenkey.org] \
    [--rewrite-only] \
    [--dry-run-omeka-rewrite] \
    [--replace-wordpress-uploads] \
    [--replace-omeka-files] \
    [--skip-verify] \
    --yes

Inputs can be .sql/.sql.gz and tar.gz or directory paths.
This script only writes to:
- dev MySQL containers
- wordpress/uploads
- omeka/files
EOF
}

WORDPRESS_SQL=""
OMEKA_SQL=""
WORDPRESS_UPLOADS_SRC=""
OMEKA_FILES_SRC=""
ENV_FILE=".env.dev"
SOURCE_WORDPRESS_URL="https://www.ravenkey.org"
SOURCE_OMEKA_URL="https://archive.ravenkey.org"
CONFIRM="false"
REWRITE_ONLY="false"
DRY_RUN_OMEKA_REWRITE="false"
REPLACE_WORDPRESS_UPLOADS="false"
REPLACE_OMEKA_FILES="false"
SKIP_VERIFY="false"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --wordpress-sql)
      WORDPRESS_SQL="$2"
      shift 2
      ;;
    --omeka-sql)
      OMEKA_SQL="$2"
      shift 2
      ;;
    --wordpress-uploads)
      WORDPRESS_UPLOADS_SRC="$2"
      shift 2
      ;;
    --omeka-files)
      OMEKA_FILES_SRC="$2"
      shift 2
      ;;
    --env-file)
      ENV_FILE="$2"
      shift 2
      ;;
    --source-wordpress-url)
      SOURCE_WORDPRESS_URL="$2"
      shift 2
      ;;
    --source-omeka-url)
      SOURCE_OMEKA_URL="$2"
      shift 2
      ;;
    --yes)
      CONFIRM="true"
      shift
      ;;
    --rewrite-only)
      REWRITE_ONLY="true"
      shift
      ;;
    --dry-run-omeka-rewrite)
      DRY_RUN_OMEKA_REWRITE="true"
      shift
      ;;
    --replace-wordpress-uploads)
      REPLACE_WORDPRESS_UPLOADS="true"
      shift
      ;;
    --replace-omeka-files)
      REPLACE_OMEKA_FILES="true"
      shift
      ;;
    --skip-verify)
      SKIP_VERIFY="true"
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
  echo "Refusing destructive refresh without --yes" >&2
  exit 1
}

if [[ "$REWRITE_ONLY" != "true" ]]; then
  for p in "$WORDPRESS_SQL" "$OMEKA_SQL" "$WORDPRESS_UPLOADS_SRC" "$OMEKA_FILES_SRC"; do
    [[ -n "$p" ]] || { echo "Missing required input argument." >&2; usage; exit 1; }
    [[ -e "$p" ]] || { echo "Missing file/path: $p" >&2; exit 1; }
  done
fi

[[ -f "$ENV_FILE" ]] || { echo "Missing env file: $ENV_FILE" >&2; exit 1; }
ENV_FILE="$(cd "$(dirname "$ENV_FILE")" && pwd)/$(basename "$ENV_FILE")"

set -a
source "$ENV_FILE"
set +a

require_var() {
  local name="$1"
  [[ -n "${!name:-}" ]] || { echo "Missing required variable: $name" >&2; exit 1; }
}

require_var WORDPRESS_DB_NAME
require_var WORDPRESS_DB_USER
require_var WORDPRESS_DB_PASSWORD
require_var WORDPRESS_DB_ROOT_PASSWORD
require_var OMEKA_DB_NAME
require_var OMEKA_DB_USER
require_var OMEKA_DB_PASSWORD
require_var OMEKA_DB_ROOT_PASSWORD
require_var WORDPRESS_PUBLIC_URL
require_var OMEKA_PUBLIC_URL
require_var OMEKA_INTERNAL_URL
require_var OMEKA_SITE_SLUG

mkdir -p wordpress/uploads omeka/files omeka/config

# Ensure dev stack is up.
COMPOSE_FILE="${ROOT_DIR}/docker/docker-compose.dev.yml"
docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" up -d >/dev/null

WP_DB_CONTAINER="ravenkey-wp-db-dev"
OMEKA_DB_CONTAINER="ravenkey-omeka-db-dev"
WP_APP_CONTAINER="ravenkey-wordpress-dev"

for c in "$WP_DB_CONTAINER" "$OMEKA_DB_CONTAINER" "$WP_APP_CONTAINER"; do
  docker ps --format '{{.Names}}' | grep -qx "$c" || { echo "Container not running: $c" >&2; exit 1; }
done

TIMESTAMP="$(date -u +%Y%m%d-%H%M%S)"
BACKUP_DIR=""
if [[ "$REWRITE_ONLY" != "true" ]]; then
  BACKUP_DIR="backups/dev-refresh-${TIMESTAMP}"
  mkdir -p "$BACKUP_DIR"
fi

if [[ "$REWRITE_ONLY" != "true" ]]; then
  echo "Creating local pre-refresh safety backup at $BACKUP_DIR ..."
  docker exec "$WP_DB_CONTAINER" sh -lc "mysqldump -uroot -p'${WORDPRESS_DB_ROOT_PASSWORD}' '${WORDPRESS_DB_NAME}'" 2>/dev/null > "$BACKUP_DIR/wordpress-dev-pre-refresh.sql"
  docker exec "$OMEKA_DB_CONTAINER" sh -lc "mysqldump -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' '${OMEKA_DB_NAME}'" 2>/dev/null > "$BACKUP_DIR/omeka-dev-pre-refresh.sql"
  rsync -a wordpress/uploads/ "$BACKUP_DIR/wordpress-uploads/"
  rsync -a omeka/files/ "$BACKUP_DIR/omeka-files/"
fi

if [[ "$REWRITE_ONLY" != "true" ]]; then
  echo "Resetting and importing WordPress DB ..."
  docker exec "$WP_DB_CONTAINER" sh -lc "mysql -uroot -p'${WORDPRESS_DB_ROOT_PASSWORD}' -e \"DROP DATABASE IF EXISTS \\\`${WORDPRESS_DB_NAME}\\\`; CREATE DATABASE \\\`${WORDPRESS_DB_NAME}\\\`;\"" 2>/dev/null
  if [[ "$WORDPRESS_SQL" == *.gz ]]; then
    gzip -dc "$WORDPRESS_SQL" \
      | awk -v db="$WORDPRESS_DB_NAME" '
          /^CREATE DATABASE / { next }
          /^USE `.*`;$/ { printf "USE `%s`;\n", db; next }
          { print }
        ' \
      | docker exec -i "$WP_DB_CONTAINER" sh -lc "mysql -uroot -p'${WORDPRESS_DB_ROOT_PASSWORD}' '${WORDPRESS_DB_NAME}'" 2>/dev/null
  else
    cat "$WORDPRESS_SQL" \
      | awk -v db="$WORDPRESS_DB_NAME" '
          /^CREATE DATABASE / { next }
          /^USE `.*`;$/ { printf "USE `%s`;\n", db; next }
          { print }
        ' \
      | docker exec -i "$WP_DB_CONTAINER" sh -lc "mysql -uroot -p'${WORDPRESS_DB_ROOT_PASSWORD}' '${WORDPRESS_DB_NAME}'" 2>/dev/null
  fi
fi

if [[ "$REWRITE_ONLY" != "true" ]]; then
  echo "Resetting and importing Omeka DB ..."
  docker exec "$OMEKA_DB_CONTAINER" sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' -e \"DROP DATABASE IF EXISTS \\\`${OMEKA_DB_NAME}\\\`; CREATE DATABASE \\\`${OMEKA_DB_NAME}\\\`; GRANT ALL PRIVILEGES ON \\\`${OMEKA_DB_NAME}\\\`.* TO '${OMEKA_DB_USER}'@'%'; FLUSH PRIVILEGES;\"" 2>/dev/null
  if [[ "$OMEKA_SQL" == *.gz ]]; then
    gzip -dc "$OMEKA_SQL" \
      | awk -v db="$OMEKA_DB_NAME" '
          /^CREATE DATABASE / { next }
          /^USE `.*`;$/ { printf "USE `%s`;\n", db; next }
          { print }
        ' \
      | docker exec -i "$OMEKA_DB_CONTAINER" sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' '${OMEKA_DB_NAME}'" 2>/dev/null
  else
    cat "$OMEKA_SQL" \
      | awk -v db="$OMEKA_DB_NAME" '
          /^CREATE DATABASE / { next }
          /^USE `.*`;$/ { printf "USE `%s`;\n", db; next }
          { print }
        ' \
      | docker exec -i "$OMEKA_DB_CONTAINER" sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' '${OMEKA_DB_NAME}'" 2>/dev/null
  fi
fi

extract_sync_path() {
  local src="$1"
  local target_name="$2"
  local destination="$3"
  local replace_mode="$4"

  mkdir -p "$destination"

  if [[ -d "$src" ]]; then
    if [[ "$replace_mode" == "true" ]]; then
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
  if [[ "$target_name" == "wordpress_uploads" ]]; then
    for path in \
      "$tmpdir/wp-content/uploads" \
      "$tmpdir/uploads" \
      "$tmpdir/var/www/html/wp-content/uploads"; do
      if [[ -d "$path" ]]; then
        candidate="$path"
        break
      fi
    done
  else
    for path in \
      "$tmpdir/files" \
      "$tmpdir/var/www/html/files"; do
      if [[ -d "$path" ]]; then
        candidate="$path"
        break
      fi
    done
  fi

  if [[ -z "$candidate" ]]; then
    echo "Could not locate expected content directory in archive: $src" >&2
    rm -rf "$tmpdir"
    exit 1
  fi

  if [[ "$replace_mode" == "true" ]]; then
    rsync -a --delete "$candidate"/ "$destination"/
  else
    rsync -a "$candidate"/ "$destination"/
  fi
  rm -rf "$tmpdir"
}

if [[ "$REWRITE_ONLY" != "true" ]]; then
  if [[ "$REPLACE_WORDPRESS_UPLOADS" == "true" ]]; then
    echo "Refreshing wordpress/uploads (replace mode) ..."
  else
    echo "Refreshing wordpress/uploads (safe merge mode) ..."
  fi
  extract_sync_path "$WORDPRESS_UPLOADS_SRC" "wordpress_uploads" "wordpress/uploads" "$REPLACE_WORDPRESS_UPLOADS"

  if [[ "$REPLACE_OMEKA_FILES" == "true" ]]; then
    echo "Refreshing omeka/files (replace mode) ..."
  else
    echo "Refreshing omeka/files (safe merge mode) ..."
  fi
  extract_sync_path "$OMEKA_FILES_SRC" "omeka_files" "omeka/files" "$REPLACE_OMEKA_FILES"
fi

replace_wp_url() {
  local old_url="$1"
  local new_url="$2"
  docker exec "$WP_APP_CONTAINER" wp search-replace "$old_url" "$new_url" \
    --all-tables \
    --precise \
    --skip-columns=guid \
    --allow-root \
    --path=/var/www/html >/dev/null
}

echo "Applying WordPress URL rewrites ..."
echo "Bridge public URL target: ${OMEKA_PUBLIC_URL}"
echo "Bridge internal URL target: ${OMEKA_INTERNAL_URL}"
replace_wp_url "$SOURCE_WORDPRESS_URL" "$WORDPRESS_PUBLIC_URL"
replace_wp_url "${SOURCE_WORDPRESS_URL/https:\/\//http://}" "$WORDPRESS_PUBLIC_URL"
replace_wp_url "$SOURCE_OMEKA_URL" "$OMEKA_PUBLIC_URL"
replace_wp_url "${SOURCE_OMEKA_URL/https:\/\//http://}" "$OMEKA_PUBLIC_URL"

docker exec "$WP_APP_CONTAINER" wp option update home "$WORDPRESS_PUBLIC_URL" --allow-root --path=/var/www/html >/dev/null
docker exec "$WP_APP_CONTAINER" wp option update siteurl "$WORDPRESS_PUBLIC_URL" --allow-root --path=/var/www/html >/dev/null
docker exec "$WP_APP_CONTAINER" wp eval "
\$opts = get_option('ravenkey_archive_bridge_options', []);
if (!is_array(\$opts)) { \$opts = []; }
\$opts['api_base_url'] = '${OMEKA_PUBLIC_URL}';
\$opts['api_internal_base_url'] = '${OMEKA_INTERNAL_URL}';
update_option('ravenkey_archive_bridge_options', \$opts);
" --allow-root --path=/var/www/html >/dev/null 2>&1 || true
docker exec "$WP_APP_CONTAINER" wp rewrite flush --hard --allow-root --path=/var/www/html >/dev/null 2>&1 || true

sql_escape_literal() {
  printf "%s" "$1" | sed "s/'/''/g"
}

rewrite_omeka_url_in_all_text_columns() {
  local old_url="$1"
  local new_url="$2"

  local old_esc new_esc
  old_esc="$(sql_escape_literal "$old_url")"
  new_esc="$(sql_escape_literal "$new_url")"

  local targets
  targets="$(docker exec "$OMEKA_DB_CONTAINER" mysql -uroot -p"${OMEKA_DB_ROOT_PASSWORD}" -N "$OMEKA_DB_NAME" -e "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='${OMEKA_DB_NAME}' AND DATA_TYPE IN ('char','varchar','text','mediumtext','longtext') ORDER BY TABLE_NAME, COLUMN_NAME;" 2>/dev/null)"

  if [[ -z "$targets" ]]; then
    echo "Omeka rewrite failed: no text columns found in database ${OMEKA_DB_NAME}" >&2
    exit 1
  fi

  local count=0
  while IFS=$'\t' read -r table_name column_name; do
    [[ -n "${table_name:-}" ]] || { echo "Omeka rewrite failed: empty table identifier." >&2; exit 1; }
    [[ -n "${column_name:-}" ]] || { echo "Omeka rewrite failed: empty column identifier for table ${table_name}." >&2; exit 1; }
    [[ "$table_name" =~ ^[A-Za-z0-9_]+$ ]] || { echo "Omeka rewrite failed: unsafe table identifier '${table_name}'." >&2; exit 1; }
    [[ "$column_name" =~ ^[A-Za-z0-9_]+$ ]] || { echo "Omeka rewrite failed: unsafe column identifier '${column_name}'." >&2; exit 1; }

    count=$((count + 1))
    echo "Omeka rewrite target [$count]: ${table_name}.${column_name}"

    if [[ "$DRY_RUN_OMEKA_REWRITE" == "true" ]]; then
      continue
    fi

    docker exec "$OMEKA_DB_CONTAINER" mysql -uroot -p"${OMEKA_DB_ROOT_PASSWORD}" -N "$OMEKA_DB_NAME" -e "UPDATE \`${table_name}\` SET \`${column_name}\` = REPLACE(\`${column_name}\`, '${old_esc}', '${new_esc}') WHERE \`${column_name}\` LIKE '%${old_esc}%';" >/dev/null 2>&1
  done <<< "$targets"

  if (( count == 0 )); then
    echo "Omeka rewrite failed: no rewrite targets iterated." >&2
    exit 1
  fi

  if [[ "$DRY_RUN_OMEKA_REWRITE" == "true" ]]; then
    echo "Omeka rewrite dry-run completed with ${count} target columns."
  else
    echo "Omeka rewrite completed with ${count} target columns."
  fi
}

echo "Applying Omeka URL rewrites ..."
rewrite_omeka_url_in_all_text_columns "$SOURCE_OMEKA_URL" "$OMEKA_PUBLIC_URL"
rewrite_omeka_url_in_all_text_columns "${SOURCE_OMEKA_URL/https:\/\//http://}" "$OMEKA_PUBLIC_URL"
rewrite_omeka_url_in_all_text_columns "$SOURCE_WORDPRESS_URL" "$WORDPRESS_PUBLIC_URL"
rewrite_omeka_url_in_all_text_columns "${SOURCE_WORDPRESS_URL/https:\/\//http://}" "$WORDPRESS_PUBLIC_URL"

echo "Enforcing Omeka site slug for DEV ..."
docker exec "$OMEKA_DB_CONTAINER" sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' '${OMEKA_DB_NAME}' -e \"UPDATE site SET slug='${OMEKA_SITE_SLUG}' WHERE id=(SELECT id FROM (SELECT id FROM site ORDER BY id ASC LIMIT 1) AS s);\"" 2>/dev/null

echo "Restarting app containers ..."
docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" restart wordpress omeka >/dev/null

wait_for_http_ready() {
  local label="$1"
  local url="$2"
  local attempts="${3:-45}"
  local sleep_seconds="${4:-2}"
  local code=""
  local n

  for n in $(seq 1 "$attempts"); do
    code="$(curl -sS -o /dev/null -w '%{http_code}' "$url" || true)"
    if [[ "$code" =~ ^(200|301|302|303|307|308)$ ]]; then
      echo "PASS: ${label} became reachable (${code})"
      return 0
    fi
    sleep "$sleep_seconds"
  done

  echo "WARN: ${label} did not become reachable after restart yet (last code: ${code:-000})"
  return 1
}

echo "Waiting for WordPress and Omeka to settle after restart ..."
wait_for_http_ready "WordPress" "${WORDPRESS_PUBLIC_URL%/}/" || true
wait_for_http_ready "Omeka" "${OMEKA_PUBLIC_URL%/}/" || true

if [[ "$SKIP_VERIFY" == "true" ]]; then
  echo "Skipping strict verification at caller request."
  exit 0
fi

echo "Running strict Omeka media integrity check ..."
verify_ok="false"
for attempt in 1 2 3; do
  echo "Verification attempt ${attempt}/3 ..."
  if ./scripts/verify-dev-refresh.sh --env-file "$ENV_FILE"; then
    verify_ok="true"
    break
  fi
  if (( attempt < 3 )); then
    echo "Verification failed on attempt ${attempt}; waiting 20s before retry ..."
    sleep 20
  fi
done

if [[ "$verify_ok" != "true" ]]; then
  echo "Dev refresh failed: verification did not pass after retries." >&2
  exit 1
fi

cat <<EOF
Dev refresh complete.
Safety backup: ${BACKUP_DIR:-not-created (rewrite-only mode)}

Run verification:
  ./scripts/verify-dev-refresh.sh --env-file $ENV_FILE
EOF
