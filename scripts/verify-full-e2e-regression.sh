#!/usr/bin/env bash
set -euo pipefail

usage() {
  cat <<'EOF'
Usage:
  scripts/verify-full-e2e-regression.sh [--env-file .env.dev]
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

failures=0
declare -a stage_results=()
RAVENKEY_STRICT_OMEKA_MEDIA_CHECK="${RAVENKEY_STRICT_OMEKA_MEDIA_CHECK:-${CI:-0}}"

STRICT_OMEKA_MEDIA_CHECK="${RAVENKEY_STRICT_OMEKA_MEDIA_CHECK,,}"
if [[ "$STRICT_OMEKA_MEDIA_CHECK" == "1" || "$STRICT_OMEKA_MEDIA_CHECK" == "true" || "$STRICT_OMEKA_MEDIA_CHECK" == "yes" || "$STRICT_OMEKA_MEDIA_CHECK" == "on" ]]; then
  strict_media_mode="enabled"
else
  strict_media_mode="disabled"
fi
echo "Media check mode: strict download validation for Omeka media is ${strict_media_mode} (RAVENKEY_STRICT_OMEKA_MEDIA_CHECK=${RAVENKEY_STRICT_OMEKA_MEDIA_CHECK})."

run_stage() {
  local label="$1"
  shift

  echo ""
  echo "==== ${label} ===="
  set +e
  "$@"
  local status=$?
  set -e

  if [[ $status -eq 0 ]]; then
    echo "PASS: ${label}"
    stage_results+=("PASS|${label}")
  else
    echo "FAIL: ${label} (exit ${status})"
    stage_results+=("FAIL|${label}|${status}")
    failures=$((failures + 1))
  fi
}

run_stage \
  "Platform verify (infra, content, routes, staff/user workflows)" \
  ./scripts/verify-dev-refresh.sh --env-file "$ENV_FILE"

run_stage \
  "External link leakage check (no dev/staging/prod RavenKey LLC URLs)" \
  ./scripts/verify-no-external-ravenkey-links.sh --env-file "$ENV_FILE"

run_stage \
  "Deployment profile validation (mode, URLs, PHP, single-theme baseline)" \
  ./scripts/verify-deployment-profile.sh --env-file "$ENV_FILE"

run_stage \
  "Theme integration validation (WordPress + wp-admin + Archive + admin surfaces)" \
  ./scripts/verify-theme-integration.sh --env-file "$ENV_FILE"

run_stage \
  "REST/API contract verification" \
  ./scripts/verify-rest-api-contracts.sh

run_stage \
  "Browser E2E verification (Playwright)" \
  env \
    RAVENKEY_STRICT_OMEKA_MEDIA_CHECK="$RAVENKEY_STRICT_OMEKA_MEDIA_CHECK" \
    RAVENKEY_ENV_FILE="$ENV_FILE" \
    npm run test:e2e

echo ""
echo "==== Regression Summary ===="
for item in "${stage_results[@]}"; do
  IFS='|' read -r state label status <<<"$item"
  if [[ "$state" == "PASS" ]]; then
    echo "PASS: ${label}"
  else
    echo "FAIL: ${label} (exit ${status})"
  fi
done

if (( failures > 0 )); then
  echo "Full E2E regression completed with ${failures} failing stage(s)."
  exit 1
fi

echo "Full E2E regression completed with no failing stages."
