#!/usr/bin/env bash
# Copyright (c) 2026 RavenKey. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey Engineering Team
# scripts/preflight-verify.sh
# Fast preflight checks before promotion or release.

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "$PROJECT_ROOT"

echo "== Ravenkey preflight verification =="

echo ""
echo "1) Shell syntax checks"
bash -n scripts/build-and-push-images.sh
bash -n scripts/build-and-push-with-cloud-build.sh
bash -n scripts/deploy-to-vms.sh
bash -n scripts/deploy-environment.sh
bash -n scripts/smoke-test-mobile-api.sh
bash -n scripts/ensure-mobile-test-user.sh
bash -n scripts/health-check-content.sh
bash -n scripts/verify-backup.sh
echo "PASS: shell syntax"

echo ""
echo "2) PHP lint checks"
if command -v php >/dev/null 2>&1; then
  php -l wordpress/plugins/ravenkey-archive-bridge/ravenkey-archive-bridge.php
  php -l wordpress/wp-content/themes/ravenkey-theme-portal-pro/functions.php
  if [[ -f wordpress/wp-content/themes/ravenkey-theme-portal-pro/page-collection.php ]]; then
    php -l wordpress/wp-content/themes/ravenkey-theme-portal-pro/page-collection.php
  fi
  if [[ -f wordpress/wp-content/themes/ravenkey-theme-portal-pro/page-submit.php ]]; then
    php -l wordpress/wp-content/themes/ravenkey-theme-portal-pro/page-submit.php
  fi
  echo "PASS: php lint (local php)"
elif command -v docker >/dev/null 2>&1; then
  docker run --rm -v "$PROJECT_ROOT:/workspace" -w /workspace php:8.2-cli php -l wordpress/plugins/ravenkey-archive-bridge/ravenkey-archive-bridge.php
  docker run --rm -v "$PROJECT_ROOT:/workspace" -w /workspace php:8.2-cli php -l wordpress/wp-content/themes/ravenkey-theme-portal-pro/functions.php
  if [[ -f wordpress/wp-content/themes/ravenkey-theme-portal-pro/page-collection.php ]]; then
    docker run --rm -v "$PROJECT_ROOT:/workspace" -w /workspace php:8.2-cli php -l wordpress/wp-content/themes/ravenkey-theme-portal-pro/page-collection.php
  fi
  if [[ -f wordpress/wp-content/themes/ravenkey-theme-portal-pro/page-submit.php ]]; then
    docker run --rm -v "$PROJECT_ROOT:/workspace" -w /workspace php:8.2-cli php -l wordpress/wp-content/themes/ravenkey-theme-portal-pro/page-submit.php
  fi
  echo "PASS: php lint (docker php:8.2-cli)"
else
  echo "WARN: php and docker are unavailable; skipped php lint"
fi

echo ""
echo "Preflight verification complete."
