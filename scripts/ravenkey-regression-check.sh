#!/usr/bin/env bash
# Copyright (c) 2026 RavenKey. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey Engineering Team
set -Eeuo pipefail

# RavenKey all-in-one regression checker
# Usage:
#   chmod +x ravenkey-regression-check.sh
#   ./ravenkey-regression-check.sh
# Optional:
#   ./ravenkey-regression-check.sh --env dev
#   ./ravenkey-regression-check.sh --env staging
#   ./ravenkey-regression-check.sh --env prod
#   ./ravenkey-regression-check.sh --env all
#
# Optional overrides:
#   EXPECT_WP_THEME="ravenkey-theme-portal-institutional" EXPECT_OMEKA_THEME="ravenkey-archive" ./ravenkey-regression-check.sh --env all

ENVIRONMENT="all"
TIMEOUT=20

EXPECT_WP_THEME="${EXPECT_WP_THEME:-ravenkey-theme-portal-institutional}"
EXPECT_OMEKA_THEME="${EXPECT_OMEKA_THEME:-ravenkey-archive}"
EXPECT_OMEKA_SLUG="${EXPECT_OMEKA_SLUG:-archive}"
EXPECT_ARCHIVE_TITLE="${EXPECT_ARCHIVE_TITLE:-Nulato Archive}"
EXPECT_PORTAL_TEXT="${EXPECT_PORTAL_TEXT:-Ravenkey}"
EXPECT_ARCHIVE_TEXT="${EXPECT_ARCHIVE_TEXT:-Archive}"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --env)
      ENVIRONMENT="${2:-all}"
      shift 2
      ;;
    --timeout)
      TIMEOUT="${2:-20}"
      shift 2
      ;;
    -h|--help)
      grep '^#' "$0" | sed 's/^# \{0,1\}//'
      exit 0
      ;;
    *)
      echo "Unknown argument: $1" >&2
      exit 1
      ;;
  esac
done

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

PASS_COUNT=0
FAIL_COUNT=0
WARN_COUNT=0

pass() {
  echo -e "${GREEN}PASS${NC} - $1"
  PASS_COUNT=$((PASS_COUNT + 1))
}

fail() {
  echo -e "${RED}FAIL${NC} - $1"
  FAIL_COUNT=$((FAIL_COUNT + 1))
}

warn() {
  echo -e "${YELLOW}WARN${NC} - $1"
  WARN_COUNT=$((WARN_COUNT + 1))
}

info() {
  echo -e "${BLUE}$1${NC}"
}

http_code() {
  curl -k -sS -L --max-time "$TIMEOUT" -o /dev/null -w "%{http_code}" "$1" || echo "000"
}

fetch() {
  curl -k -sS -L --max-time "$TIMEOUT" "$1"
}

headers() {
  curl -k -sS -I --max-time "$TIMEOUT" "$1"
}

check_status_200() {
  local url="$1"
  local label="$2"
  local code
  code="$(http_code "$url")"
  if [[ "$code" == "200" ]]; then
    pass "$label returned 200 ($url)"
  else
    fail "$label expected 200 but got $code ($url)"
  fi
}

check_redirect_to_https() {
  local http_url="$1"
  local host="$2"
  local out
  out="$(headers "$http_url" || true)"
  if echo "$out" | grep -Eiq '^location: https://'; then
    pass "$host redirects HTTP to HTTPS"
  else
    fail "$host did not redirect HTTP to HTTPS"
  fi
}

check_contains() {
  local url="$1"
  local needle="$2"
  local label="$3"
  local body
  body="$(fetch "$url" || true)"
  if echo "$body" | grep -Fqi "$needle"; then
    pass "$label contains '$needle'"
  else
    warn "$label did not contain '$needle' ($url)"
  fi
}

check_not_contains() {
  local url="$1"
  local needle="$2"
  local label="$3"
  local body
  body="$(fetch "$url" || true)"
  if echo "$body" | grep -Fqi "$needle"; then
    fail "$label unexpectedly contains '$needle' ($url)"
  else
    pass "$label does not contain '$needle'"
  fi
}

check_json_contains() {
  local url="$1"
  local needle="$2"
  local label="$3"
  local body
  body="$(fetch "$url" || true)"
  if echo "$body" | grep -Fq "$needle"; then
    pass "$label matched $needle"
  else
    fail "$label missing $needle ($url)"
  fi
}

check_wordpress_basic() {
  local wp_base="$1"
  local env_name="$2"

  info "Checking WordPress for $env_name"
  check_redirect_to_https "http://${wp_base#https://}" "$wp_base"
  check_status_200 "$wp_base/" "$env_name WordPress homepage"
  check_status_200 "$wp_base/wp-json" "$env_name WordPress REST index"
  check_status_200 "$wp_base/wp-json/wp/v2/types" "$env_name WordPress type API"
  check_contains "$wp_base/" "$EXPECT_PORTAL_TEXT" "$env_name WordPress homepage"
  check_contains "$wp_base/" "/wp-content/themes/$EXPECT_WP_THEME/" "$env_name WordPress homepage active theme assets"

  local body
  body="$(fetch "$wp_base/" || true)"
  if echo "$body" | grep -Eqi '502 Bad Gateway|504 Gateway Time-out|403 Forbidden|There has been a critical error on this website|Fatal error'; then
    fail "$env_name WordPress homepage shows a fatal/gateway/forbidden error"
  else
    pass "$env_name WordPress homepage does not show fatal/gateway errors"
  fi
}

check_omeka_basic() {
  local archive_base="$1"
  local env_name="$2"

  info "Checking Omeka for $env_name"
  check_redirect_to_https "http://${archive_base#https://}" "$archive_base"
  check_status_200 "$archive_base/s/$EXPECT_OMEKA_SLUG" "$env_name archive landing page"
  check_status_200 "$archive_base/s/$EXPECT_OMEKA_SLUG/item-set/1" "$env_name archive item-set 1"
  check_status_200 "$archive_base/api/sites" "$env_name Omeka sites API"
  check_contains "$archive_base/s/$EXPECT_OMEKA_SLUG" "$EXPECT_ARCHIVE_TEXT" "$env_name archive landing page"
  check_not_contains "$archive_base/s/$EXPECT_OMEKA_SLUG/item-set/1" 'The page you requested could not be found' "$env_name archive item-set 1"
  check_not_contains "$archive_base/s/$EXPECT_OMEKA_SLUG/item-set/1" 'Fatal error' "$env_name archive item-set 1"

  local sites_json
  sites_json="$(fetch "$archive_base/api/sites" || true)"
  if echo "$sites_json" | grep -Fq '"o:slug":"'"$EXPECT_OMEKA_SLUG"'"'; then
    pass "$env_name Omeka site slug is $EXPECT_OMEKA_SLUG"
  else
    fail "$env_name Omeka site slug $EXPECT_OMEKA_SLUG not found in API"
  fi

  if echo "$sites_json" | grep -Fq '"o:theme":"'"$EXPECT_OMEKA_THEME"'"'; then
    pass "$env_name Omeka theme is $EXPECT_OMEKA_THEME"
  else
    fail "$env_name Omeka theme $EXPECT_OMEKA_THEME not found in API"
  fi

  if echo "$sites_json" | grep -Fq '"o:title":"'"$EXPECT_ARCHIVE_TITLE"'"'; then
    pass "$env_name Omeka title is $EXPECT_ARCHIVE_TITLE"
  else
    warn "$env_name Omeka title $EXPECT_ARCHIVE_TITLE not found in API"
  fi
}

run_env() {
  local name="$1"
  local wp="$2"
  local archive="$3"

  local upper_name
  upper_name="$(echo "$name" | tr '[:lower:]' '[:upper:]')"
  echo
  info "==================== ${upper_name} ===================="
  check_wordpress_basic "$wp" "$name"
  check_omeka_basic "$archive" "$name"
}

case "$ENVIRONMENT" in
  prod|production)
    run_env "prod" "https://www.ravenkey.org" "https://archive.ravenkey.org"
    ;;
  dev)
    run_env "dev" "https://dev.ravenkey.org" "https://archive-dev.ravenkey.org"
    ;;
  staging)
    run_env "staging" "https://staging.ravenkey.org" "https://archive-staging.ravenkey.org"
    ;;
  all)
    run_env "prod" "https://www.ravenkey.org" "https://archive.ravenkey.org"
    run_env "dev" "https://dev.ravenkey.org" "https://archive-dev.ravenkey.org"
    run_env "staging" "https://staging.ravenkey.org" "https://archive-staging.ravenkey.org"
    ;;
  *)
    echo "Invalid --env value: $ENVIRONMENT" >&2
    exit 1
    ;;
esac

echo
info "==================== SUMMARY ===================="
echo -e "Passed: ${GREEN}${PASS_COUNT}${NC}"
echo -e "Warnings: ${YELLOW}${WARN_COUNT}${NC}"
echo -e "Failed: ${RED}${FAIL_COUNT}${NC}"

if [[ "$FAIL_COUNT" -gt 0 ]]; then
  exit 1
fi
