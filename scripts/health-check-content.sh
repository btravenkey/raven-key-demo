#!/usr/bin/env bash
# Copyright (c) 2026 RavenKey LLC. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey LLC
# scripts/health-check-content.sh
# Enhancement #3 — Content Health Check Script
# Verifies all critical WordPress pages and archive endpoints return 200.
# Sends an alert email if any gaps are detected.
# Usage: ./scripts/health-check-content.sh [dev|live]
# Recommended: Run as a daily cron job on the VM.

set -euo pipefail

ENV="${1:-dev}"
ALERT_EMAIL="${ALERT_EMAIL:-info@ravenkey.org}"
SUBJECT_PREFIX="[RavenKey LLC Content Health]"
BODY_FILE="$(mktemp /tmp/rk_health_body.XXXXXX)"
trap 'rm -f "$BODY_FILE"' EXIT

if [[ "$ENV" == "live" ]]; then
  PORTAL_BASE="https://www.ravenkey.org"
  ARCHIVE_BASE="https://archive.ravenkey.org"
else
  PORTAL_BASE="https://dev.ravenkey.org"
  ARCHIVE_BASE="https://archive-dev.ravenkey.org"
fi

PASS=0
FAIL=0
FAILURES=()

check_url() {
  local label="$1"
  local url="$2"
  local expected_text="${3:-}"

  local code
  code="$(curl -sS -L -o "$BODY_FILE" -w "%{http_code}" --max-time 10 "$url" 2>/dev/null || echo "000")"

  if [[ "$code" != "200" ]]; then
    echo "FAIL [$code] $label — $url"
    FAILURES+=("FAIL [$code] $label: $url")
    FAIL=$((FAIL + 1))
    return
  fi

  if [[ -n "$expected_text" ]]; then
    if ! grep -qF "$expected_text" "$BODY_FILE" 2>/dev/null; then
      echo "FAIL [content missing: '$expected_text'] $label — $url"
      FAILURES+=("FAIL [content-missing] $label: $url (expected: '$expected_text')")
      FAIL=$((FAIL + 1))
      return
    fi
  fi

  echo "PASS $label — $url"
  PASS=$((PASS + 1))
}

echo "=== RavenKey LLC Content Health Check — $ENV ==="
echo "Portal: $PORTAL_BASE"
echo "Archive: $ARCHIVE_BASE"
echo ""

# ------------------------------------------
# WordPress Portal: Core Pages
# ------------------------------------------
check_url "Homepage"                   "$PORTAL_BASE/"                            "RavenKey LLC"
check_url "About"                      "$PORTAL_BASE/about/"                     "RavenKey LLC"
check_url "Villages"                   "$PORTAL_BASE/villages/"                  "Villages"
check_url "Archive Gateway"            "$PORTAL_BASE/archive/"                   "archive"
check_url "Oral Histories"             "$PORTAL_BASE/oral-histories/"            "Oral"
check_url "Photographs"                "$PORTAL_BASE/photographs/"               "Photograph"
check_url "Language"                   "$PORTAL_BASE/language/"                  "Language"
check_url "Documents"                  "$PORTAL_BASE/documents/"                 "Document"
check_url "Contact"                    "$PORTAL_BASE/contact/"                   "contact"
check_url "Privacy Notice"             "$PORTAL_BASE/privacy/"                   "Privacy"
check_url "Terms of Use"               "$PORTAL_BASE/terms/"                     "Terms"
check_url "Accessibility"              "$PORTAL_BASE/accessibility/"             "Accessibility"
check_url "Funding & Partnerships"     "$PORTAL_BASE/funding-partnerships/"      "Funding"
check_url "Cultural Use Policy"        "$PORTAL_BASE/cultural-use-policy/"       "Cultural"

# ------------------------------------------
# WordPress Portal: Village Pages
# ------------------------------------------
check_url "Nulato Village"             "$PORTAL_BASE/villages/nulato/"           "Nulato"

# ------------------------------------------
# WordPress REST API Endpoints
# ------------------------------------------
check_url "WP REST API Types"          "$PORTAL_BASE/wp-json/wp/v2/types"        "village"
check_url "Unified Search Endpoint"    "$PORTAL_BASE/wp-json/ravenkey/v1/search?q=nulato" "results"

# ------------------------------------------
# Omeka Archive
# ------------------------------------------
check_url "Archive Landing"            "$ARCHIVE_BASE/s/archive"                 "Archive"
check_url "Archive Items Browse"       "$ARCHIVE_BASE/s/archive/item"            ""
check_url "Archive Item Sets"          "$ARCHIVE_BASE/api/sites"                 ""

echo ""
echo "=== SUMMARY ==="
echo "Passed: $PASS"
echo "Failed: $FAIL"

if [[ $FAIL -gt 0 ]]; then
  echo ""
  echo "FAILURES:"
  for f in "${FAILURES[@]}"; do
    echo "  - $f"
  done

  # Send alert email if mail is available
  if command -v mail &>/dev/null || command -v sendmail &>/dev/null; then
    BODY="RavenKey LLC content health check detected $FAIL failure(s) on $ENV."$'\n\n'
    for f in "${FAILURES[@]}"; do
      BODY+="  - $f"$'\n'
    done
    BODY+=$'\n'"Run './scripts/health-check-content.sh $ENV' for full details."
    echo "$BODY" | mail -s "$SUBJECT_PREFIX $FAIL failure(s) on $ENV" "$ALERT_EMAIL" 2>/dev/null || true
    echo ""
    echo "Alert email sent to $ALERT_EMAIL"
  else
    echo "(No mail command available — alert not emailed)"
  fi

  exit 1
fi

echo ""
echo "All checks passed. Platform is healthy."
exit 0
