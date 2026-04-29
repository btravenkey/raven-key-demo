#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "$PROJECT_ROOT"

echo "==== Full Local Quality Pipeline ===="

echo ""
./scripts/verify-public-boundaries.sh

echo ""
echo "== Shellcheck-free syntax validation for shell scripts (bash -n) =="
git ls-files '*.sh' | xargs -r bash -n
echo "PASS: shell scripts are syntactically valid (bash -n)."

if command -v php >/dev/null 2>&1; then
  echo ""
  echo "== PHP lint validation (best effort) =="
  git ls-files '*.php' | xargs -r php -l
  echo "PASS: PHP syntax validation completed."
else
  echo ""
  echo "WARN: php binary not available; skipping php lint validation."
fi

echo ""
echo "== Docker compose config validation =="
make test-compose

echo ""
echo "PASS: local quality pipeline completed."
