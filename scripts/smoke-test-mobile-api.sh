#!/usr/bin/env bash
# Copyright (c) 2026 RavenKey. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey Engineering Team
set -euo pipefail

if [[ $# -lt 1 ]]; then
  echo "Usage: $0 <portal-base-url> [username] [password]"
  exit 1
fi

BASE_URL="${1%/}"
USERNAME="${2:-}"
PASSWORD="${3:-}"

echo "Checking routes on ${BASE_URL} ..."
INDEX_JSON="$(curl -fsS "${BASE_URL}/wp-json/")"
for route in \
  "/ravenkey/v1/mobile-login" \
  "/ravenkey/v1/mobile-publish" \
  "/ravenkey/v1/mobile-review-items" \
  "/ravenkey/v1/mobile-session"
do
  echo "${INDEX_JSON}" | jq -e --arg route "${route}" '.routes[$route]' >/dev/null
done

if [[ -n "${USERNAME}" && -n "${PASSWORD}" ]]; then
  echo "Checking login and reviewer permissions ..."
  LOGIN_JSON="$(curl -fsS -X POST "${BASE_URL}/wp-json/ravenkey/v1/mobile-login" \
    -H 'Content-Type: application/json' \
    -d "{\"login\":\"${USERNAME}\",\"password\":\"${PASSWORD}\"}")"
  echo "${LOGIN_JSON}" | jq -e '.access_token' >/dev/null
  echo "${LOGIN_JSON}" | jq '{user: .user.username, can_publish: .permissions.can_publish_archive, can_review: .permissions.can_review_archive}'

  TOKEN="$(echo "${LOGIN_JSON}" | jq -r '.access_token')"
  curl -fsS "${BASE_URL}/wp-json/ravenkey/v1/mobile-session" \
    -H "Authorization: Bearer ${TOKEN}" | jq '{authenticated, user: .user.username, can_review: .permissions.can_review_archive}'
fi

if [[ -n "${OMEKA_URL:-}" ]]; then
  echo "Checking archive site identity on ${OMEKA_URL} ..."
  SITES_JSON="$(curl -fsS "${OMEKA_URL%/}/api/sites")"
  echo "${SITES_JSON}" | jq -e '
    map(select(."o:slug" == "archive" and ."o:theme" == "ravenkey-archive")) | length >= 1
  ' >/dev/null
  curl -fsS -I "${OMEKA_URL%/}/s/archive" >/dev/null
fi

echo "Smoke test passed."
