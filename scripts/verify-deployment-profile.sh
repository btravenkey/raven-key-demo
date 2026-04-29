#!/usr/bin/env bash
set -euo pipefail

usage() {
  cat <<'EOF'
Usage:
  scripts/verify-deployment-profile.sh [--env-file .env.dev]
EOF
}

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "$ROOT_DIR"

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

mode="${RAVENKEY_DEPLOYMENT_MODE:-local}"
wp_url="${WORDPRESS_PUBLIC_URL:-}"
omeka_url="${OMEKA_PUBLIC_URL:-}"
loopback_setting="${RAVENKEY_ENABLE_LOCAL_LOOPBACK_PROXY:-auto}"

require_non_empty() {
  local label="$1"
  local value="$2"
  [[ -n "$value" ]] || { echo "FAIL: missing required env value: ${label}" >&2; exit 1; }
}

require_non_empty "WORDPRESS_PUBLIC_URL" "$wp_url"
require_non_empty "OMEKA_PUBLIC_URL" "$omeka_url"

case "$mode" in
  local|library_node|portal_host|saas_host) ;;
  *)
    echo "FAIL: unsupported RAVENKEY_DEPLOYMENT_MODE=${mode}" >&2
    exit 1
    ;;
esac

is_local_url() {
  local value="$1"
  [[ "$value" =~ ^https?://(localhost|127\.0\.0\.1)(:[0-9]+)?(/|$) ]]
}

if [[ "$mode" == "local" ]]; then
  if ! is_local_url "$wp_url"; then
    echo "FAIL: local mode requires WORDPRESS_PUBLIC_URL to be localhost/127.0.0.1 (got ${wp_url})" >&2
    exit 1
  fi
  if ! is_local_url "$omeka_url"; then
    echo "FAIL: local mode requires OMEKA_PUBLIC_URL to be localhost/127.0.0.1 (got ${omeka_url})" >&2
    exit 1
  fi
else
  if is_local_url "$wp_url" || is_local_url "$omeka_url"; then
    echo "WARN: non-local mode (${mode}) is configured with localhost URLs."
  fi
fi

echo "PASS: deployment mode is valid (${mode})"
echo "PASS: WORDPRESS_PUBLIC_URL=${wp_url}"
echo "PASS: OMEKA_PUBLIC_URL=${omeka_url}"

case "$loopback_setting" in
  auto|on|off|1|0|true|false|yes|no) ;;
  *)
    echo "FAIL: invalid RAVENKEY_ENABLE_LOCAL_LOOPBACK_PROXY=${loopback_setting}" >&2
    exit 1
    ;;
esac
echo "PASS: loopback proxy setting is valid (${loopback_setting})"

if ! docker ps --format '{{.Names}}' | grep -Fxq 'ravenkey-wordpress-dev'; then
  echo "WARN: ravenkey-wordpress-dev is not running; skipping runtime checks."
  exit 0
fi

wp_php_version="$(docker exec ravenkey-wordpress-dev php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;' 2>/dev/null || true)"
if [[ -z "$wp_php_version" ]]; then
  echo "FAIL: unable to read PHP version from wordpress container" >&2
  exit 1
fi

wp_php_major="${wp_php_version%%.*}"
wp_php_minor="${wp_php_version#*.}"
wp_php_minor="${wp_php_minor%%.*}"
if (( wp_php_major < 8 || (wp_php_major == 8 && wp_php_minor < 3) )); then
  echo "FAIL: wordpress PHP version must be >= 8.3 (found ${wp_php_version})" >&2
  exit 1
fi
echo "PASS: wordpress PHP version is ${wp_php_version} (>=8.3)"

theme_rows="$(docker exec ravenkey-wordpress-dev wp theme list --fields=name,status --format=csv --allow-root --path=/var/www/html 2>/dev/null || true)"
if [[ -z "$theme_rows" ]]; then
  echo "FAIL: unable to read wordpress theme list" >&2
  exit 1
fi

theme_count="$(printf '%s\n' "$theme_rows" | tail -n +2 | sed '/^[[:space:]]*$/d' | wc -l | tr -d ' ')"
active_theme="$(printf '%s\n' "$theme_rows" | awk -F',' 'NR>1 && $2=="active" {print $1}' | head -n1)"
if [[ "$theme_count" != "1" ]]; then
  echo "FAIL: expected exactly one installed theme, found ${theme_count}" >&2
  exit 1
fi
if [[ "$active_theme" != "ravenkey-theme-portal-institutional" ]]; then
  echo "FAIL: expected active theme ravenkey-theme-portal-institutional, found ${active_theme:-none}" >&2
  exit 1
fi
echo "PASS: single-theme baseline is intact (${active_theme})"

if [[ "$mode" == "local" ]]; then
  local_rest_status="$(docker exec ravenkey-wordpress-dev sh -lc "curl -sS -o /dev/null -w '%{http_code}' 'http://localhost:8090/wp-json/wp/v2/types/post?context=edit'" || true)"
  if [[ -z "$local_rest_status" || "$local_rest_status" == "000" ]]; then
    echo "FAIL: local loopback REST call to localhost:8090 failed from wordpress container" >&2
    exit 1
  fi
  echo "PASS: local loopback REST endpoint is reachable from container (HTTP ${local_rest_status})"
fi

echo "Deployment profile verification complete."
