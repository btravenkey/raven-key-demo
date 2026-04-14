#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "$ROOT_DIR"

usage() {
  cat <<'EOF'
Usage:
  scripts/verify-dev-refresh.sh [--env-file .env.dev]
EOF
}

ENV_FILE=".env.dev"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --env-file)
      ENV_FILE="$2"
      shift 2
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

[[ -f "$ENV_FILE" ]] || { echo "Missing env file: $ENV_FILE" >&2; exit 1; }

set -a
source "$ENV_FILE"
set +a

require_var() {
  local name="$1"
  [[ -n "${!name:-}" ]] || { echo "Missing required variable: $name" >&2; exit 1; }
}

require_var WORDPRESS_PUBLIC_URL
require_var OMEKA_PUBLIC_URL
require_var OMEKA_DB_NAME
require_var OMEKA_DB_ROOT_PASSWORD
require_var RAVENKEY_BETA_LOCK_ENABLED

failures=0

check_http() {
  local label="$1"
  local url="$2"
  local code
  code="$(curl -sS -o /tmp/dev-verify-body.txt -w '%{http_code}' "$url")"
  if [[ "$code" =~ ^(200|301|302|303|307|308)$ ]]; then
    echo "PASS: $label ($code)"
  else
    echo "FAIL: $label ($code)"
    failures=$((failures + 1))
  fi
}

check_optional_http() {
  local label="$1"
  local url="$2"
  local code
  code="$(curl -sS -o /tmp/dev-verify-body.txt -w '%{http_code}' "$url")"
  if [[ "$code" =~ ^(200|301|302|303|307|308)$ ]]; then
    echo "PASS: $label ($code)"
  else
    echo "WARN: $label ($code)"
  fi
}

# Container and DB checks
for c in ravenkey-wordpress-dev ravenkey-omeka-dev ravenkey-wp-db-dev ravenkey-omeka-db-dev ravenkey-caddy-dev; do
  if docker ps --format '{{.Names}}' | grep -qx "$c"; then
    echo "PASS: container running: $c"
  else
    echo "FAIL: container missing: $c"
    failures=$((failures + 1))
  fi
done

check_http "WordPress home" "$WORDPRESS_PUBLIC_URL/"
check_http "Omeka home" "$OMEKA_PUBLIC_URL/"
for p in ${VERIFY_WORDPRESS_PATHS:-/archive/ /collection/}; do
  check_optional_http "WordPress content path $p" "${WORDPRESS_PUBLIC_URL%/}${p}"
done

if docker exec ravenkey-wordpress-dev wp core is-installed --allow-root --path=/var/www/html >/dev/null 2>&1; then
  echo "PASS: WordPress installed"
else
  echo "FAIL: WordPress not installed"
  failures=$((failures + 1))
fi

wp_home="$(docker exec ravenkey-wordpress-dev wp option get home --allow-root --path=/var/www/html 2>/dev/null | tr -d '\r')"
wp_siteurl="$(docker exec ravenkey-wordpress-dev wp option get siteurl --allow-root --path=/var/www/html 2>/dev/null | tr -d '\r')"
if [[ "$wp_home" == "$WORDPRESS_PUBLIC_URL" && "$wp_siteurl" == "$WORDPRESS_PUBLIC_URL" ]]; then
  echo "PASS: WordPress URLs match local dev"
else
  echo "FAIL: WordPress URL mismatch (home=$wp_home siteurl=$wp_siteurl)"
  failures=$((failures + 1))
fi

active_theme="$(docker exec ravenkey-wordpress-dev wp option get stylesheet --allow-root --path=/var/www/html 2>/dev/null | tr -d '\r')"
if docker exec ravenkey-wordpress-dev test -d "/var/www/html/wp-content/themes/$active_theme"; then
  echo "PASS: Active theme resolves ($active_theme)"
else
  echo "FAIL: Active theme missing ($active_theme)"
  failures=$((failures + 1))
fi

bridge_json="$(docker exec ravenkey-wordpress-dev wp option get ravenkey_archive_bridge_options --format=json --allow-root --path=/var/www/html 2>/dev/null || true)"
if [[ -n "$bridge_json" ]] && command -v jq >/dev/null 2>&1; then
  bridge_url="$(printf '%s' "$bridge_json" | jq -r '.api_base_url // empty')"
  if [[ "$bridge_url" == "$OMEKA_PUBLIC_URL" ]]; then
    echo "PASS: Bridge API URL points to local Omeka"
  else
    echo "FAIL: Bridge API URL mismatch ($bridge_url)"
    failures=$((failures + 1))
  fi
else
  echo "WARN: Could not parse ravenkey_archive_bridge_options"
fi

omeka_site_count="$(docker exec ravenkey-omeka-db-dev sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' -N -e \"SELECT COUNT(*) FROM site;\" '${OMEKA_DB_NAME}'" 2>/dev/null || echo 0)"
if [[ "$omeka_site_count" =~ ^[0-9]+$ ]] && (( omeka_site_count > 0 )); then
  echo "PASS: Omeka site records present ($omeka_site_count)"
else
  echo "FAIL: Omeka site records missing"
  failures=$((failures + 1))
fi

home_html="$(curl -sS "$WORDPRESS_PUBLIC_URL/" || true)"
if printf '%s' "$home_html" | rg -q "archive|Archive|$OMEKA_PUBLIC_URL"; then
  echo "PASS: WordPress content contains archive/link signals"
else
  echo "WARN: Archive links not detected on homepage response"
fi

wp_status="$(curl -sS -o /dev/null -w '%{http_code}' "$WORDPRESS_PUBLIC_URL/")"
omeka_status="$(curl -sS -o /dev/null -w '%{http_code}' "$OMEKA_PUBLIC_URL/")"
if [[ "${RAVENKEY_BETA_LOCK_ENABLED}" == "1" ]]; then
  if [[ "$wp_status" =~ ^30[1278]$ || "$wp_status" == "302" ]] && [[ "$omeka_status" =~ ^30[1278]$ || "$omeka_status" == "302" ]]; then
    echo "PASS: Beta lock appears active (redirects)"
  else
    echo "WARN: Beta lock enabled but redirect behavior not observed (wp=$wp_status omeka=$omeka_status)"
  fi
else
  echo "PASS: Beta lock disabled in env"
fi

if (( failures > 0 )); then
  echo "Verification failed with $failures hard failure(s)."
  exit 1
fi

echo "Verification completed with no hard failures."
