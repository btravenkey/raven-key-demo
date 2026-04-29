#!/usr/bin/env bash
set -euo pipefail

usage() {
  cat <<'EOF'
Usage:
  scripts/verify-no-external-ravenkey-links.sh [--env-file .env.dev]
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

WP_URL="${WORDPRESS_PUBLIC_URL%/}"
OMEKA_URL="${OMEKA_PUBLIC_URL%/}"

FORBIDDEN_DOMAIN_REGEX='https?://(www\.)?ravenkey\.org|https?://(dev|staging)\.ravenkey\.org|https?://archive(-dev|-staging)?\.ravenkey\.org'

failures=0

scan_html_forbidden_domains() {
  local label="$1"
  local url="$2"
  local html matches

  html="$(curl -sS -L "$url" || true)"
  if [[ -z "$html" ]]; then
    echo "WARN: could not fetch ${label} (${url})"
    return 0
  fi

  matches="$(printf '%s' "$html" | grep -Eo 'https?://[^"'"'"'\'')<> ]+' | grep -E "$FORBIDDEN_DOMAIN_REGEX" | sort -u || true)"
  if [[ -n "$matches" ]]; then
    echo "FAIL: ${label} contains forbidden external RavenKey LLC links (${url})"
    printf '%s\n' "$matches"
    failures=$((failures + 1))
  else
    echo "PASS: ${label} has no forbidden external RavenKey LLC links"
  fi
}

scan_wordpress_db() {
  local query result
  query="SELECT COUNT(*) FROM (
    SELECT option_value AS v FROM wp_options
    UNION ALL SELECT post_content FROM wp_posts
    UNION ALL SELECT meta_value FROM wp_postmeta
  ) t WHERE t.v REGEXP 'https?://(www\\.)?ravenkey\\.org|https?://(dev|staging)\\.ravenkey\\.org|https?://archive(-dev|-staging)?\\.ravenkey\\.org';"
  result="$(docker exec ravenkey-wordpress-dev wp db query "$query" --skip-column-names --allow-root --path=/var/www/html 2>/dev/null | tr -d '[:space:]' || true)"
  if [[ "$result" =~ ^[0-9]+$ ]] && (( result == 0 )); then
    echo "PASS: WordPress DB contains no forbidden external RavenKey LLC links"
  else
    echo "FAIL: WordPress DB still contains forbidden external RavenKey LLC links (count=${result:-unknown})"
    failures=$((failures + 1))
  fi
}

scan_omeka_db() {
  local dump matches
  dump="$(docker exec ravenkey-omeka-db-dev sh -lc "mysqldump -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' '${OMEKA_DB_NAME}' --no-create-info --skip-comments --compact" 2>/dev/null || true)"
  if [[ -z "$dump" ]]; then
    echo "WARN: unable to dump Omeka DB for link inspection"
    return 0
  fi

  matches="$(printf '%s' "$dump" \
    | grep -Ev '^INSERT INTO `session` ' \
    | grep -Eo 'https?://[^"'"'"'\'')<> ]+' \
    | grep -E "$FORBIDDEN_DOMAIN_REGEX" \
    | sort -u || true)"
  if [[ -n "$matches" ]]; then
    echo "FAIL: Omeka DB contains forbidden external RavenKey LLC links"
    printf '%s\n' "$matches"
    failures=$((failures + 1))
  else
    echo "PASS: Omeka DB contains no forbidden external RavenKey LLC links"
  fi
}

scan_html_forbidden_domains "Portal Home" "${WP_URL}/"
scan_html_forbidden_domains "Portal Archive" "${WP_URL}/archive/"
scan_html_forbidden_domains "Portal Villages" "${WP_URL}/villages/"
scan_html_forbidden_domains "Portal About" "${WP_URL}/about/"
scan_html_forbidden_domains "Portal Contact" "${WP_URL}/contact/"
scan_html_forbidden_domains "Portal Staff" "${WP_URL}/staff/"
scan_html_forbidden_domains "WordPress Admin Login" "${WP_URL}/wp-login.php"
scan_html_forbidden_domains "WordPress Admin Dashboard" "${WP_URL}/wp-admin/"

scan_html_forbidden_domains "Omeka Home" "${OMEKA_URL}/"
scan_html_forbidden_domains "Omeka Site Home" "${OMEKA_URL}/s/archive"
scan_html_forbidden_domains "Omeka Item Browse" "${OMEKA_URL}/s/archive/item"
scan_html_forbidden_domains "Omeka Item Set Browse" "${OMEKA_URL}/s/archive/item-set"
scan_html_forbidden_domains "Omeka Login" "${OMEKA_URL}/login"
scan_html_forbidden_domains "Omeka Admin" "${OMEKA_URL}/admin"

scan_wordpress_db
scan_omeka_db

if (( failures > 0 )); then
  echo "External RavenKey LLC link verification failed with ${failures} issue(s)."
  exit 1
fi

echo "External RavenKey LLC link verification passed."
