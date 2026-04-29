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
require_var OMEKA_INTERNAL_URL
require_var OMEKA_SITE_SLUG
require_var OMEKA_DB_NAME
require_var OMEKA_DB_ROOT_PASSWORD
require_var WORDPRESS_DB_NAME
require_var WORDPRESS_DB_ROOT_PASSWORD
require_var RAVENKEY_BETA_LOCK_ENABLED

failures=0

wait_http_ready() {
  local label="$1"
  local url="$2"
  local attempts="${3:-30}"
  local sleep_seconds="${4:-2}"
  local code=""
  local n

  for n in $(seq 1 "$attempts"); do
    code="$(curl -sS -o /dev/null -w '%{http_code}' "$url" || true)"
    if [[ "$code" =~ ^(200|301|302|303|307|308)$ ]]; then
      echo "PASS: $label became reachable ($code)"
      return 0
    fi
    sleep "$sleep_seconds"
  done

  echo "WARN: $label did not become reachable in time (last code: ${code:-000})"
  return 1
}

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

check_required_http() {
  local label="$1"
  local url="$2"
  local code
  code="$(curl -sS -o /tmp/dev-verify-body.txt -w '%{http_code}' "$url" || true)"
  if [[ "$code" =~ ^(200|301|302|303|307|308)$ ]]; then
    echo "PASS: $label ($code)"
  else
    echo "FAIL: $label ($code)"
    failures=$((failures + 1))
  fi
}

normalize_wp_link() {
  local url="$1"
  if [[ "$url" =~ ^https?:// ]]; then
    printf '%s\n' "$url"
    return 0
  fi
  if [[ "$url" =~ ^/ ]]; then
    printf '%s%s\n' "${WORDPRESS_PUBLIC_URL%/}" "$url"
    return 0
  fi
  printf '%s\n' "$url"
}

get_first_omeka_id() {
  local resource="$1"
  local json compact id
  json="$(curl -sS "${OMEKA_PUBLIC_URL%/}/api/${resource}?per_page=1" || true)"
  compact="$(printf '%s' "$json" | tr -d '\r\n\t ')"
  id="$(printf '%s' "$compact" | grep -Eo '"o:id":[0-9]+' | head -n1 | grep -Eo '[0-9]+' || true)"
  printf '%s\n' "$id"
}

check_wordpress_site_paths() {
  local path
  local critical_paths=(
    "/about/"
    "/villages/"
    "/archive/"
    "/archive-items/"
    "/archive-item-sets/"
    "/contact/"
    "/funding-partnerships/"
    "/privacy/"
    "/terms/"
    "/accessibility/"
    "/cultural-use-policy/"
  )

  for path in "${critical_paths[@]}"; do
    check_required_http "WordPress site path ${path}" "${WORDPRESS_PUBLIC_URL%/}${path}"
  done
}

check_wordpress_menu_links() {
  local menu_list
  menu_list="$(docker exec ravenkey-wordpress-dev wp menu list --format=csv --fields=slug,name --allow-root --path=/var/www/html 2>/dev/null || true)"
  if [[ -z "$menu_list" ]]; then
    echo "WARN: No WordPress menus found via wp-cli."
    return 0
  fi

  local menu_line=0
  local menu_slug menu_name
  while IFS=',' read -r menu_slug menu_name; do
    menu_line=$((menu_line + 1))
    if (( menu_line == 1 )); then
      continue
    fi

    menu_slug="${menu_slug%\"}"
    menu_slug="${menu_slug#\"}"
    menu_name="${menu_name%\"}"
    menu_name="${menu_name#\"}"
    [[ -n "$menu_slug" ]] || continue

    local menu_csv
    menu_csv="$(docker exec ravenkey-wordpress-dev wp menu item list "$menu_slug" --format=csv --fields=title,url --allow-root --path=/var/www/html 2>/dev/null || true)"
    if [[ -z "$menu_csv" ]]; then
      echo "WARN: Menu has no items or cannot be listed (${menu_name}/${menu_slug})."
      continue
    fi

    local line_num=0
    local title url normalized
    while IFS=',' read -r title url; do
      line_num=$((line_num + 1))
      if (( line_num == 1 )); then
        continue
      fi
      title="${title%\"}"
      title="${title#\"}"
      url="${url%\"}"
      url="${url#\"}"
      [[ -n "$url" ]] || continue

      normalized="$(normalize_wp_link "$url")"
      if [[ "$normalized" == "${WORDPRESS_PUBLIC_URL%/}"* ]]; then
        check_required_http "Menu link ${menu_name}:${title}" "$normalized"
      elif [[ "$normalized" =~ ^https?:// ]]; then
        echo "WARN: Menu external link skipped (${menu_name}:${title} -> ${normalized})"
      else
        echo "WARN: Menu link unresolved (${menu_name}:${title} -> ${url})"
      fi
    done <<< "$menu_csv"
  done <<< "$menu_list"
}

check_wordpress_footer_markup() {
  local home_html
  home_html="$(curl -sS "${WORDPRESS_PUBLIC_URL%/}/" || true)"
  if [[ -z "$home_html" ]]; then
    echo "FAIL: Could not fetch WordPress home for footer validation."
    failures=$((failures + 1))
    return 0
  fi

  local footer_markers=(
    "footer-title\">RavenKey LLC"
    "info@ravenkey.org"
    "/privacy/"
    "/terms/"
    "/accessibility/"
    "/cultural-use-policy/"
    "/funding-partnerships/"
  )
  local marker
  for marker in "${footer_markers[@]}"; do
    if printf '%s' "$home_html" | grep -Fq "$marker"; then
      echo "PASS: WordPress footer marker present (${marker})"
    else
      echo "FAIL: WordPress footer marker missing (${marker})"
      failures=$((failures + 1))
    fi
  done

}

check_wordpress_theme_consistency() {
  local item_id item_set_id
  item_id="$(get_first_omeka_id 'items')"
  item_set_id="$(get_first_omeka_id 'item_sets')"

  local routes=(
    "/"
    "/archive/"
    "/archive-items/"
    "/archive-item-sets/"
    "/about/"
    "/villages/"
    "/contact/"
  )

  if [[ -n "$item_id" ]]; then
    routes+=("/archive-item/?id=${item_id}")
  fi
  if [[ -n "$item_set_id" ]]; then
    routes+=("/archive-item-set/?id=${item_set_id}")
  fi

  local route url html marker has_missing
  local markers=(
    "wp-theme-ravenkey-theme-portal-institutional"
    "<header class=\"site-header\">"
    "footer-title\">RavenKey LLC"
  )

  for route in "${routes[@]}"; do
    url="${WORDPRESS_PUBLIC_URL%/}${route}"
    html="$(curl -sS "$url" || true)"
    if [[ -z "$html" ]]; then
      echo "FAIL: WordPress theme check could not fetch ${url}"
      failures=$((failures + 1))
      continue
    fi

    has_missing=0
    for marker in "${markers[@]}"; do
      if ! printf '%s' "$html" | grep -Fq "$marker"; then
        has_missing=1
        echo "FAIL: WordPress route ${route} missing theme marker (${marker})"
      fi
    done

    if (( has_missing == 0 )); then
      echo "PASS: WordPress route ${route} uses institutional theme shell"
    else
      failures=$((failures + 1))
    fi
  done
}

check_portal_footer_links_from_omeka() {
  local archive_html
  local probe_path="/s/${OMEKA_SITE_SLUG}/item"
  local item_id
  item_id="$(get_first_omeka_id 'items')"
  if [[ -n "$item_id" ]]; then
    probe_path="/s/${OMEKA_SITE_SLUG}/item/${item_id}"
  fi

  archive_html="$(curl -sS "${OMEKA_PUBLIC_URL%/}${probe_path}" || true)"
  if [[ -z "$archive_html" ]]; then
    echo "FAIL: Could not fetch Archive archive page for footer-link validation (${probe_path})."
    failures=$((failures + 1))
    return 0
  fi

  local expected_links=(
    "${WORDPRESS_PUBLIC_URL%/}/about/"
    "${WORDPRESS_PUBLIC_URL%/}/villages/"
    "${WORDPRESS_PUBLIC_URL%/}/archive/"
    "${WORDPRESS_PUBLIC_URL%/}/contact/"
    "${WORDPRESS_PUBLIC_URL%/}/funding-partnerships/"
    "${WORDPRESS_PUBLIC_URL%/}/privacy/"
    "${WORDPRESS_PUBLIC_URL%/}/terms/"
    "${WORDPRESS_PUBLIC_URL%/}/accessibility/"
    "${WORDPRESS_PUBLIC_URL%/}/cultural-use-policy/"
  )

  local link
  for link in "${expected_links[@]}"; do
    if printf '%s' "$archive_html" | grep -Fq "$link"; then
      echo "PASS: Archive footer contains portal link ${link}"
      check_required_http "Archive footer portal target ${link}" "$link"
    else
      echo "FAIL: Archive footer missing portal link ${link}"
      failures=$((failures + 1))
    fi
  done
}

check_omeka_theme_consistency() {
  local site_root="${OMEKA_PUBLIC_URL%/}/s/${OMEKA_SITE_SLUG}"
  local expected_redirect="${WORDPRESS_PUBLIC_URL%/}/archive/"
  local redirect_code redirect_url

  redirect_code="$(curl -sS -o /dev/null -w '%{http_code}' "$site_root" || true)"
  redirect_url="$(curl -sS -o /dev/null -w '%{redirect_url}' "$site_root" || true)"
  if [[ "$redirect_code" == "302" && "$redirect_url" == "$expected_redirect" ]]; then
    echo "PASS: Archive site root redirects to portal archive (${expected_redirect})"
  elif [[ "$redirect_code" == "200" ]]; then
    local root_html root_marker root_has_missing
    root_html="$(curl -sS "$site_root" || true)"
    if [[ -z "$root_html" ]]; then
      echo "FAIL: Archive site root returned 200 but no body (${site_root})"
      failures=$((failures + 1))
    else
      root_has_missing=0
      for root_marker in \
        "ravenkey-archive-theme" \
        "<header class=\"site-header\">" \
        "footer-title\">RavenKey LLC" \
        "${WORDPRESS_PUBLIC_URL%/}/archive/"
      do
        if ! printf '%s' "$root_html" | grep -Fq "$root_marker"; then
          root_has_missing=1
          echo "FAIL: Archive site root missing marker (${root_marker})"
        fi
      done

      if (( root_has_missing == 0 )); then
        echo "PASS: Archive site root renders integrated archive theme shell"
      else
        failures=$((failures + 1))
      fi
    fi
  else
    echo "FAIL: Archive site root redirect mismatch (code=${redirect_code} redirect=${redirect_url:-none})"
    failures=$((failures + 1))
  fi

  local item_id item_set_id
  item_id="$(get_first_omeka_id 'items')"
  item_set_id="$(get_first_omeka_id 'item_sets')"

  local routes=(
    "/s/${OMEKA_SITE_SLUG}/item"
    "/s/${OMEKA_SITE_SLUG}/item-set"
  )
  if [[ -n "$item_id" ]]; then
    routes+=("/s/${OMEKA_SITE_SLUG}/item/${item_id}")
  fi
  if [[ -n "$item_set_id" ]]; then
    routes+=("/s/${OMEKA_SITE_SLUG}/item-set/${item_set_id}")
  fi

  local route url html marker has_missing
  local markers=(
    "ravenkey-archive-theme"
    "<header class=\"site-header\">"
    "footer-title\">RavenKey LLC"
  )

  for route in "${routes[@]}"; do
    url="${OMEKA_PUBLIC_URL%/}${route}"
    html="$(curl -sS "$url" || true)"
    if [[ -z "$html" ]]; then
      echo "FAIL: Archive theme check could not fetch ${url}"
      failures=$((failures + 1))
      continue
    fi

    has_missing=0
    for marker in "${markers[@]}"; do
      if ! printf '%s' "$html" | grep -Fq "$marker"; then
        has_missing=1
        echo "FAIL: Archive route ${route} missing theme marker (${marker})"
      fi
    done

    if (( has_missing == 0 )); then
      echo "PASS: Archive route ${route} uses archive theme shell"
    else
      failures=$((failures + 1))
    fi
  done
}

check_omeka_admin_portal_integration() {
  local module_state
  module_state="$(docker exec ravenkey-omeka-db-dev sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' -N -e \"SELECT is_active FROM module WHERE id='RavenkeyAdminPortal' LIMIT 1;\" '${OMEKA_DB_NAME}'" 2>/dev/null | tr -d '[:space:]' || true)"
  if [[ "$module_state" == "1" ]]; then
    echo "PASS: Archive RavenkeyAdminPortal module is active"
  else
    echo "FAIL: Archive RavenkeyAdminPortal module is not active"
    failures=$((failures + 1))
  fi

  check_required_http "Archive admin portal CSS asset" "${OMEKA_PUBLIC_URL%/}/modules/RavenkeyAdminPortal/asset/css/ravenkey-admin-portal.css"
  check_required_http "Archive admin portal JS asset" "${OMEKA_PUBLIC_URL%/}/modules/RavenkeyAdminPortal/asset/js/ravenkey-admin-portal.js"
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

wait_http_ready "WordPress home warmup" "$WORDPRESS_PUBLIC_URL/" 40 2 || true
wait_http_ready "Archive home warmup" "$OMEKA_PUBLIC_URL/" 40 2 || true

check_http "WordPress home" "$WORDPRESS_PUBLIC_URL/"
check_http "Archive home" "$OMEKA_PUBLIC_URL/"
check_required_http "WordPress login" "${WORDPRESS_PUBLIC_URL%/}/wp-login.php"
check_required_http "WordPress admin" "${WORDPRESS_PUBLIC_URL%/}/wp-admin/"
check_required_http "WordPress REST API" "${WORDPRESS_PUBLIC_URL%/}/wp-json/"
check_required_http "Archive login" "${OMEKA_PUBLIC_URL%/}/login"
check_required_http "Archive admin" "${OMEKA_PUBLIC_URL%/}/admin"
check_required_http "Archive API items" "${OMEKA_PUBLIC_URL%/}/api/items?per_page=1"
for p in ${VERIFY_WORDPRESS_PATHS:-/archive/ /archive-item-sets/ /archive-items/}; do
  check_optional_http "WordPress content path $p" "${WORDPRESS_PUBLIC_URL%/}${p}"
done

check_wordpress_site_paths
check_wordpress_menu_links
check_wordpress_theme_consistency
check_wordpress_footer_markup
check_portal_footer_links_from_omeka
check_omeka_theme_consistency
check_omeka_admin_portal_integration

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
  bridge_public_url="$(printf '%s' "$bridge_json" | jq -r '.api_base_url // empty')"
  bridge_internal_url="$(printf '%s' "$bridge_json" | jq -r '.api_internal_base_url // empty')"
  echo "INFO: Bridge public URL: ${bridge_public_url:-<empty>}"
  echo "INFO: Bridge internal URL: ${bridge_internal_url:-<empty>}"

  if [[ "$bridge_public_url" == "$OMEKA_PUBLIC_URL" ]]; then
    echo "PASS: Bridge public API URL matches local browser Archive URL"
  elif [[ -z "$bridge_public_url" ]]; then
    echo "WARN: Bridge public API URL option is empty; runtime env override should provide ${OMEKA_PUBLIC_URL}"
  else
    echo "FAIL: Bridge public API URL mismatch ($bridge_public_url)"
    failures=$((failures + 1))
  fi

  if [[ "$bridge_internal_url" == "$OMEKA_INTERNAL_URL" ]]; then
    echo "PASS: Bridge internal API URL matches container Archive URL"
  elif [[ -z "$bridge_internal_url" ]]; then
    echo "WARN: Bridge internal API URL option is empty; runtime env override should provide ${OMEKA_INTERNAL_URL}"
  else
    echo "FAIL: Bridge internal API URL mismatch ($bridge_internal_url)"
    failures=$((failures + 1))
  fi
else
  echo "WARN: Could not parse ravenkey_archive_bridge_options"
fi

for n in $(seq 1 30); do
  internal_code="$(docker exec ravenkey-wordpress-dev sh -lc "curl -sS -o /dev/null -w '%{http_code}' '${OMEKA_INTERNAL_URL%/}/api/sites'" 2>/dev/null || true)"
  if [[ "$internal_code" =~ ^(200|301|302|303|307|308)$ ]]; then
    break
  fi
  sleep 2
done
if [[ "$internal_code" =~ ^(200|301|302|303|307|308)$ ]]; then
  echo "PASS: WordPress container can reach Archive internal API (${OMEKA_INTERNAL_URL%/}/api/sites => $internal_code)"
else
  echo "FAIL: WordPress container cannot reach Archive internal API (${OMEKA_INTERNAL_URL%/}/api/sites => $internal_code)"
  failures=$((failures + 1))
fi

if ./scripts/verify-staff-api-rest-e2e.sh; then
  echo "PASS: Staff REST E2E flow (staff list endpoints + POST validation contracts + archive search)"
else
  echo "FAIL: Staff REST E2E flow failed"
  failures=$((failures + 1))
fi

if ./scripts/verify-portal-user-workflows-e2e.sh; then
  echo "PASS: Portal user workflows E2E (login + submit/item suggestion + access request + password reset/change)"
else
  echo "FAIL: Portal user workflows E2E failed"
  failures=$((failures + 1))
fi

omeka_site_count="$(docker exec ravenkey-omeka-db-dev sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' -N -e \"SELECT COUNT(*) FROM site;\" '${OMEKA_DB_NAME}'" 2>/dev/null || echo 0)"
if [[ "$omeka_site_count" =~ ^[0-9]+$ ]] && (( omeka_site_count > 0 )); then
  echo "PASS: Archive site records present ($omeka_site_count)"
else
  echo "FAIL: Archive site records missing"
  failures=$((failures + 1))
fi

media_rows="$(docker exec ravenkey-omeka-db-dev sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' -N -e \"SELECT storage_id, extension FROM media WHERE storage_id IS NOT NULL AND storage_id <> '' ORDER BY id;\" '${OMEKA_DB_NAME}'" 2>/dev/null || true)"
if [[ -n "$media_rows" ]]; then
  media_total=0
  media_missing=0
  while IFS=$'\t' read -r storage_id extension; do
    [[ -n "${storage_id:-}" ]] || continue
    [[ -n "${extension:-}" ]] || continue
    media_total=$((media_total + 1))
    media_path="/var/www/html/files/original/${storage_id}.${extension}"
    if ! docker exec ravenkey-omeka-dev test -f "$media_path"; then
      media_missing=$((media_missing + 1))
      if (( media_missing <= 10 )); then
        echo "MISSING MEDIA: ${OMEKA_PUBLIC_URL%/}/files/original/${storage_id}.${extension}"
      fi
    fi
  done <<< "$media_rows"

  if (( media_missing == 0 )); then
    echo "PASS: Archive media files present ($media_total/$media_total)"
  else
    echo "FAIL: Archive media files missing ($media_missing/$media_total)"
    failures=$((failures + 1))
  fi
else
  echo "WARN: Could not evaluate Archive media file integrity."
fi

wp_post_count="$(docker exec ravenkey-wp-db-dev sh -lc "mysql -uroot -p'${WORDPRESS_DB_ROOT_PASSWORD}' -N -e \"SELECT COUNT(*) FROM wp_posts WHERE post_status IN ('publish','private');\" '${WORDPRESS_DB_NAME}'" 2>/dev/null || echo 0)"
if [[ "$wp_post_count" =~ ^[0-9]+$ ]] && (( wp_post_count >= 10 )); then
  echo "PASS: WordPress post/content volume looks restored ($wp_post_count posts)"
else
  echo "FAIL: WordPress post/content volume too low ($wp_post_count posts)"
  failures=$((failures + 1))
fi

omeka_item_count="$(docker exec ravenkey-omeka-db-dev sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' -N -e \"SELECT COUNT(*) FROM item;\" '${OMEKA_DB_NAME}'" 2>/dev/null || echo 0)"
if [[ "$omeka_item_count" =~ ^[0-9]+$ ]] && (( omeka_item_count >= 3 )); then
  echo "PASS: Archive item volume looks restored ($omeka_item_count items)"
else
  echo "FAIL: Archive item volume too low ($omeka_item_count items)"
  failures=$((failures + 1))
fi

omeka_media_count="$(docker exec ravenkey-omeka-db-dev sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' -N -e \"SELECT COUNT(*) FROM media;\" '${OMEKA_DB_NAME}'" 2>/dev/null || echo 0)"
if [[ "$omeka_media_count" =~ ^[0-9]+$ ]] && (( omeka_media_count >= 1 )); then
  echo "PASS: Archive media rows present ($omeka_media_count media rows)"
else
  echo "FAIL: Archive media rows too low ($omeka_media_count media rows)"
  failures=$((failures + 1))
fi

wp_upload_file_count="$(find wordpress/uploads -type f | wc -l | tr -d ' ')"
if [[ -d "wordpress/uploads" ]] && [[ "$wp_upload_file_count" =~ ^[0-9]+$ ]]; then
  echo "PASS: WordPress uploads directory restored ($wp_upload_file_count files)"
else
  echo "FAIL: WordPress uploads look incomplete ($wp_upload_file_count files)"
  failures=$((failures + 1))
fi

omeka_file_count="$(find omeka/files -type f | wc -l | tr -d ' ')"
if [[ "$omeka_file_count" =~ ^[0-9]+$ ]] && (( omeka_file_count >= 5 )); then
  echo "PASS: Archive files restored ($omeka_file_count files)"
else
  echo "FAIL: Archive files look incomplete ($omeka_file_count files)"
  failures=$((failures + 1))
fi

home_html="$(curl -sS "$WORDPRESS_PUBLIC_URL/" || true)"
if command -v rg >/dev/null 2>&1; then
  if printf '%s' "$home_html" | rg -q "archive|Archive|$OMEKA_PUBLIC_URL"; then
    echo "PASS: WordPress content contains archive/link signals"
  else
    echo "WARN: Archive links not detected on homepage response"
  fi
elif printf '%s' "$home_html" | grep -Eq "archive|Archive|$OMEKA_PUBLIC_URL"; then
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
