#!/usr/bin/env bash
# scripts/preflight-verify.sh
# Fast preflight checks before promotion or release.

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "$PROJECT_ROOT"

echo "== RavenKey LLC preflight verification =="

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
lint_with_php() {
  local target="$1"
  php -l "$target"
}

lint_with_docker() {
  local target="$1"
  docker run --rm -v "$PROJECT_ROOT:/workspace" -w /workspace php:8.2-cli php -l "$target"
}

run_theme_lints() {
  local lint_fn="$1"
  "$lint_fn" wordpress/plugins/ravenkey-archive-bridge/ravenkey-archive-bridge.php
  local theme_dir
  for theme_dir in wordpress/themes/ravenkey-theme-portal-*; do
    if [[ ! -d "$theme_dir" ]]; then
      continue
    fi
    "$lint_fn" "$theme_dir/functions.php"
    if [[ -f "$theme_dir/page-collection.php" ]]; then
      "$lint_fn" "$theme_dir/page-collection.php"
    fi
    if [[ -f "$theme_dir/page-submit.php" ]]; then
      "$lint_fn" "$theme_dir/page-submit.php"
    fi
    if [[ -f "$theme_dir/page-staff-create-item.php" ]]; then
      "$lint_fn" "$theme_dir/page-staff-create-item.php"
    fi
    if [[ -f "$theme_dir/page-staff-create-item-set.php" ]]; then
      "$lint_fn" "$theme_dir/page-staff-create-item-set.php"
    fi
  done
}

if command -v php >/dev/null 2>&1; then
  run_theme_lints lint_with_php
  echo "PASS: php lint (local php)"
elif command -v docker >/dev/null 2>&1; then
  run_theme_lints lint_with_docker
  echo "PASS: php lint (docker php:8.2-cli)"
else
  echo "WARN: php and docker are unavailable; skipped php lint"
fi

echo ""
echo "Preflight verification complete."
