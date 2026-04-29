#!/usr/bin/env bash
set -euo pipefail

usage() {
  cat <<'USAGE'
Usage:
  scripts/verify-theme-integration.sh [--env-file .env.dev]
USAGE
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

: "${WORDPRESS_PUBLIC_URL:?Missing WORDPRESS_PUBLIC_URL}"
: "${OMEKA_PUBLIC_URL:?Missing OMEKA_PUBLIC_URL}"

WP_CONTAINER="${WP_CONTAINER:-ravenkey-wordpress-dev}"
WP_PATH="${WP_PATH:-/var/www/html}"

failures=0

pass() { echo "PASS: $1"; }
fail() { echo "FAIL: $1"; failures=$((failures + 1)); }

TMP_DIR="$(mktemp -d)"
COOKIE_FILE="${TMP_DIR}/wp-admin.cookies"
ADMIN_USER="rk_theme_audit_admin"
ADMIN_EMAIL="rk_theme_audit_admin@ravenkey.local"
ADMIN_PASSWORD="RkThemeAudit!12345"
ADMIN_CREATED=0

cleanup() {
  if [[ "$ADMIN_CREATED" == "1" ]]; then
    docker exec "$WP_CONTAINER" wp user delete "$ADMIN_USER" --yes --allow-root --path="$WP_PATH" >/dev/null 2>&1 || true
  fi
  rm -rf "$TMP_DIR"
}
trap cleanup EXIT

wp_cli() {
  docker exec "$WP_CONTAINER" wp "$@" --allow-root --path="$WP_PATH"
}

ensure_admin_user() {
  local user_id
  user_id="$(wp_cli user get "$ADMIN_USER" --field=ID 2>/dev/null || true)"
  if [[ -z "$user_id" ]]; then
    wp_cli user create "$ADMIN_USER" "$ADMIN_EMAIL" --role=administrator --user_pass="$ADMIN_PASSWORD" --display_name="RavenKey LLC Theme Audit" >/dev/null
    ADMIN_CREATED=1
  else
    wp_cli user update "$user_id" --role=administrator --user_pass="$ADMIN_PASSWORD" --user_email="$ADMIN_EMAIL" >/dev/null
  fi
}

fetch_with_cookie() {
  local url="$1"
  local out_file="$2"
  local code
  code="$(curl -sS -L -b "$COOKIE_FILE" -c "$COOKIE_FILE" -o "$out_file" -w '%{http_code}' "$url" || true)"
  printf '%s' "$code"
}

assert_contains() {
  local file="$1"
  local pattern="$2"
  local label="$3"
  if rg -q "$pattern" "$file"; then
    pass "$label"
  else
    fail "$label"
  fi
}

wp_login() {
  # Prime test cookie.
  curl -sS -c "$COOKIE_FILE" -b "$COOKIE_FILE" -o /dev/null "${WORDPRESS_PUBLIC_URL%/}/wp-login.php" || true
  local headers_file location
  headers_file="${TMP_DIR}/wp-login.headers"
  curl -sS -D "$headers_file" -o /dev/null \
    -c "$COOKIE_FILE" -b "$COOKIE_FILE" \
    -X POST "${WORDPRESS_PUBLIC_URL%/}/wp-login.php" \
    --data-urlencode "log=${ADMIN_USER}" \
    --data-urlencode "pwd=${ADMIN_PASSWORD}" \
    --data "rememberme=forever" \
    --data "wp-submit=Log In" \
    --data-urlencode "redirect_to=${WORDPRESS_PUBLIC_URL%/}/wp-admin/" \
    --data "testcookie=1"

  location="$(tr -d '\r' <"$headers_file" | awk 'tolower($1)=="location:"{print $2}' | tail -n1)"
  if [[ "$location" == *"wp-admin"* ]]; then
    pass "WordPress admin login redirect"
  else
    fail "WordPress admin login redirect"
  fi
}

check_wp_login_surface() {
  local html="${TMP_DIR}/wp-login.html"
  local code
  code="$(curl -sS -o "$html" -w '%{http_code}' "${WORDPRESS_PUBLIC_URL%/}/wp-login.php")"
  if [[ "$code" =~ ^2|3 ]]; then
    pass "WordPress login page reachable (${code})"
  else
    fail "WordPress login page reachable (${code})"
  fi
  assert_contains "$html" "admin-portal\.css" "WordPress login includes admin portal CSS"
}

check_wp_admin_surfaces() {
  local routes=(
    "/wp-admin/"
    "/wp-admin/edit.php"
    "/wp-admin/upload.php"
    "/wp-admin/edit.php?post_type=page"
    "/wp-admin/users.php"
    "/wp-admin/themes.php"
    "/wp-admin/plugins.php"
    "/wp-admin/tools.php"
    "/wp-admin/options-general.php"
    "/wp-admin/options-general.php?page=ravenkey-archive-bridge"
  )

  local route file code
  for route in "${routes[@]}"; do
    file="${TMP_DIR}/wp-admin-$(echo "$route" | sed 's#[^a-zA-Z0-9]#_#g').html"
    code="$(fetch_with_cookie "${WORDPRESS_PUBLIC_URL%/}${route}" "$file")"
    if [[ "$code" =~ ^2|3 ]]; then
      pass "WordPress admin route reachable (${route} -> ${code})"
    else
      fail "WordPress admin route reachable (${route} -> ${code})"
      continue
    fi
    assert_contains "$file" "ravenkey-admin-portal" "WordPress admin route uses RavenKey LLC admin body class (${route})"
    assert_contains "$file" "admin-portal\.css" "WordPress admin route includes admin portal CSS (${route})"
  done

  local dashboard_file="${TMP_DIR}/wp-admin-_wp_admin_.html"
  if rg -q "WordPress Events and News" "$dashboard_file"; then
    echo "WARN: WordPress dashboard still references Events and News text."
  else
    pass "WordPress dashboard no longer shows removed Events and News widget"
  fi
}

check_omeka_admin_surfaces() {
  local login_file="${TMP_DIR}/omeka-login.html"
  local admin_file="${TMP_DIR}/omeka-admin.html"
  local login_code admin_code

  login_code="$(curl -sS -o "$login_file" -w '%{http_code}' "${OMEKA_PUBLIC_URL%/}/login" || true)"
  admin_code="$(curl -sS -L -o "$admin_file" -w '%{http_code}' "${OMEKA_PUBLIC_URL%/}/admin" || true)"

  if [[ "$login_code" =~ ^2|3 ]]; then
    pass "Archive login page reachable (${login_code})"
  else
    fail "Archive login page reachable (${login_code})"
  fi

  if [[ "$admin_code" =~ ^2|3 ]]; then
    pass "Archive admin route reachable (${admin_code})"
  else
    fail "Archive admin route reachable (${admin_code})"
  fi

  assert_contains "$login_file" "RavenkeyAdminPortal" "Archive login includes RavenKey LLC admin integration assets"
  assert_contains "$admin_file" "RavenkeyAdminPortal" "Archive admin surface includes RavenKey LLC admin integration assets"
}

check_public_shell_markers() {
  local checks=(
    "${WORDPRESS_PUBLIC_URL%/}/|wp-theme-ravenkey-theme-portal-institutional"
    "${WORDPRESS_PUBLIC_URL%/}/archive/|wp-theme-ravenkey-theme-portal-institutional"
    "${OMEKA_PUBLIC_URL%/}/s/${OMEKA_SITE_SLUG:-archive}|ravenkey-archive-theme"
  )

  local entry url marker file code
  for entry in "${checks[@]}"; do
    url="${entry%%|*}"
    marker="${entry##*|}"
    file="${TMP_DIR}/public-$(echo "$url" | sed 's#[^a-zA-Z0-9]#_#g').html"
    code="$(curl -sS -L -o "$file" -w '%{http_code}' "$url" || true)"
    if [[ "$code" =~ ^2|3 ]]; then
      pass "Public surface reachable (${url} -> ${code})"
    else
      fail "Public surface reachable (${url} -> ${code})"
      continue
    fi
    assert_contains "$file" "$marker" "Public surface marker present (${url})"
  done

  local omeka_root_file="${TMP_DIR}/public-omeka-root.html"
  local omeka_root_code
  omeka_root_code="$(curl -sS -L -o "$omeka_root_file" -w '%{http_code}' "${OMEKA_PUBLIC_URL%/}/" || true)"
  if [[ "$omeka_root_code" =~ ^2|3 ]]; then
    pass "Public surface reachable (${OMEKA_PUBLIC_URL%/}/ -> ${omeka_root_code})"
  else
    fail "Public surface reachable (${OMEKA_PUBLIC_URL%/}/ -> ${omeka_root_code})"
  fi
  assert_contains "$omeka_root_file" "RavenKey LLC" "Archive root page renders RavenKey LLC branding"
}

ensure_admin_user
check_wp_login_surface
wp_login
check_wp_admin_surfaces
check_omeka_admin_surfaces
check_public_shell_markers

if (( failures > 0 )); then
  echo "Theme integration verification failed with ${failures} failure(s)."
  exit 1
fi

echo "Theme integration verification passed."
