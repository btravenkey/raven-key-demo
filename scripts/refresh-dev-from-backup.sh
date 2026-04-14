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

for p in "$WORDPRESS_SQL" "$OMEKA_SQL" "$WORDPRESS_UPLOADS_SRC" "$OMEKA_FILES_SRC"; do
  [[ -n "$p" ]] || { echo "Missing required input argument." >&2; usage; exit 1; }
  [[ -e "$p" ]] || { echo "Missing file/path: $p" >&2; exit 1; }
done

[[ -f "$ENV_FILE" ]] || { echo "Missing env file: $ENV_FILE" >&2; exit 1; }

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

mkdir -p wordpress/uploads omeka/files omeka/config

# Ensure dev stack is up.
docker compose --env-file "$ENV_FILE" -f docker/docker-compose.dev.yml up -d >/dev/null

WP_DB_CONTAINER="ravenkey-wp-db-dev"
OMEKA_DB_CONTAINER="ravenkey-omeka-db-dev"
WP_APP_CONTAINER="ravenkey-wordpress-dev"

for c in "$WP_DB_CONTAINER" "$OMEKA_DB_CONTAINER" "$WP_APP_CONTAINER"; do
  docker ps --format '{{.Names}}' | grep -qx "$c" || { echo "Container not running: $c" >&2; exit 1; }
done

TIMESTAMP="$(date -u +%Y%m%d-%H%M%S)"
BACKUP_DIR="backups/dev-refresh-${TIMESTAMP}"
mkdir -p "$BACKUP_DIR"

echo "Creating local pre-refresh safety backup at $BACKUP_DIR ..."
docker exec "$WP_DB_CONTAINER" sh -lc "mysqldump -uroot -p'${WORDPRESS_DB_ROOT_PASSWORD}' '${WORDPRESS_DB_NAME}'" > "$BACKUP_DIR/wordpress-dev-pre-refresh.sql"
docker exec "$OMEKA_DB_CONTAINER" sh -lc "mysqldump -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' '${OMEKA_DB_NAME}'" > "$BACKUP_DIR/omeka-dev-pre-refresh.sql"
rsync -a wordpress/uploads/ "$BACKUP_DIR/wordpress-uploads/"
rsync -a omeka/files/ "$BACKUP_DIR/omeka-files/"

echo "Resetting and importing WordPress DB ..."
docker exec "$WP_DB_CONTAINER" sh -lc "mysql -uroot -p'${WORDPRESS_DB_ROOT_PASSWORD}' -e \"DROP DATABASE IF EXISTS \\\`${WORDPRESS_DB_NAME}\\\`; CREATE DATABASE \\\`${WORDPRESS_DB_NAME}\\\`;\""
if [[ "$WORDPRESS_SQL" == *.gz ]]; then
  gzip -dc "$WORDPRESS_SQL" | docker exec -i "$WP_DB_CONTAINER" sh -lc "mysql -uroot -p'${WORDPRESS_DB_ROOT_PASSWORD}' '${WORDPRESS_DB_NAME}'"
else
  cat "$WORDPRESS_SQL" | docker exec -i "$WP_DB_CONTAINER" sh -lc "mysql -uroot -p'${WORDPRESS_DB_ROOT_PASSWORD}' '${WORDPRESS_DB_NAME}'"
fi

echo "Resetting and importing Omeka DB ..."
docker exec "$OMEKA_DB_CONTAINER" sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' -e \"DROP DATABASE IF EXISTS \\\`${OMEKA_DB_NAME}\\\`; CREATE DATABASE \\\`${OMEKA_DB_NAME}\\\`; GRANT ALL PRIVILEGES ON \\\`${OMEKA_DB_NAME}\\\`.* TO '${OMEKA_DB_USER}'@'%'; FLUSH PRIVILEGES;\""
if [[ "$OMEKA_SQL" == *.gz ]]; then
  gzip -dc "$OMEKA_SQL" | docker exec -i "$OMEKA_DB_CONTAINER" sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' '${OMEKA_DB_NAME}'"
else
  cat "$OMEKA_SQL" | docker exec -i "$OMEKA_DB_CONTAINER" sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' '${OMEKA_DB_NAME}'"
fi

extract_sync_path() {
  local src="$1"
  local target_name="$2"
  local destination="$3"

  rm -rf "$destination"
  mkdir -p "$destination"

  if [[ -d "$src" ]]; then
    rsync -a --delete "$src"/ "$destination"/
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

  rsync -a --delete "$candidate"/ "$destination"/
  rm -rf "$tmpdir"
}

echo "Refreshing wordpress/uploads ..."
extract_sync_path "$WORDPRESS_UPLOADS_SRC" "wordpress_uploads" "wordpress/uploads"

echo "Refreshing omeka/files ..."
extract_sync_path "$OMEKA_FILES_SRC" "omeka_files" "omeka/files"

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
replace_wp_url "$SOURCE_WORDPRESS_URL" "$WORDPRESS_PUBLIC_URL"
replace_wp_url "${SOURCE_WORDPRESS_URL/https:\/\//http://}" "$WORDPRESS_PUBLIC_URL"
replace_wp_url "$SOURCE_OMEKA_URL" "$OMEKA_PUBLIC_URL"
replace_wp_url "${SOURCE_OMEKA_URL/https:\/\//http://}" "$OMEKA_PUBLIC_URL"

docker exec "$WP_APP_CONTAINER" wp option update home "$WORDPRESS_PUBLIC_URL" --allow-root --path=/var/www/html >/dev/null
docker exec "$WP_APP_CONTAINER" wp option update siteurl "$WORDPRESS_PUBLIC_URL" --allow-root --path=/var/www/html >/dev/null
docker exec "$WP_APP_CONTAINER" wp option patch update ravenkey_archive_bridge_options api_base_url "$OMEKA_PUBLIC_URL" --allow-root --path=/var/www/html >/dev/null 2>&1 || true
docker exec "$WP_APP_CONTAINER" wp rewrite flush --hard --allow-root --path=/var/www/html >/dev/null 2>&1 || true

replace_omeka_url() {
  local old_url="$1"
  local new_url="$2"
  docker exec "$OMEKA_DB_CONTAINER" sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' '${OMEKA_DB_NAME}' <<'SQL'
DELIMITER $$
DROP PROCEDURE IF EXISTS replace_in_all_text$$
CREATE PROCEDURE replace_in_all_text(IN oldstr TEXT, IN newstr TEXT)
BEGIN
  DECLARE done INT DEFAULT FALSE;
  DECLARE t VARCHAR(255);
  DECLARE c VARCHAR(255);
  DECLARE cur CURSOR FOR
    SELECT TABLE_NAME, COLUMN_NAME
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND DATA_TYPE IN ('char','varchar','text','mediumtext','longtext');
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

  OPEN cur;
  read_loop: LOOP
    FETCH cur INTO t, c;
    IF done THEN
      LEAVE read_loop;
    END IF;
    SET @q = CONCAT('UPDATE `', t, '` SET `', c, '` = REPLACE(`', c, '`, ?, ?) WHERE `', c, '` LIKE ?');
    PREPARE stmt FROM @q;
    SET @p1 = oldstr;
    SET @p2 = newstr;
    SET @p3 = CONCAT('%', oldstr, '%');
    EXECUTE stmt USING @p1, @p2, @p3;
    DEALLOCATE PREPARE stmt;
  END LOOP;
  CLOSE cur;
END$$
DELIMITER ;
CALL replace_in_all_text('${old_url}', '${new_url}');
DROP PROCEDURE replace_in_all_text;
SQL"
}

echo "Applying Omeka URL rewrites ..."
replace_omeka_url "$SOURCE_OMEKA_URL" "$OMEKA_PUBLIC_URL"
replace_omeka_url "${SOURCE_OMEKA_URL/https:\/\//http://}" "$OMEKA_PUBLIC_URL"
replace_omeka_url "$SOURCE_WORDPRESS_URL" "$WORDPRESS_PUBLIC_URL"
replace_omeka_url "${SOURCE_WORDPRESS_URL/https:\/\//http://}" "$WORDPRESS_PUBLIC_URL"

echo "Restarting app containers ..."
docker compose --env-file "$ENV_FILE" -f docker/docker-compose.dev.yml restart wordpress omeka >/dev/null

cat <<EOF
Dev refresh complete.
Safety backup:
  $BACKUP_DIR

Run verification:
  ./scripts/verify-dev-refresh.sh --env-file $ENV_FILE
EOF
