#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
cd "$ROOT_DIR"

echo "== Public boundary scan: check for sensitive/internal markers in tracked files =="

declare -a patterns=(
  'local[-_[:space:]]*private'
  'development[[:space:]-]*notice'
  '\\b(gcp|google[[:space:]-]?cloud|google_application_credentials|service[[:space:]-]account|private[[:space:]_-]*key|ravenkey-autonomous)\\b'
)

violations=0

for pattern in "${patterns[@]}"; do
  if matches="$(git grep -n -i -E -- "$pattern" -- . 2>/dev/null)"; then
    echo "FAIL: forbidden boundary marker matched pattern '${pattern}'"
    echo "$matches"
    violations=$((violations + 1))
  fi
done

if (( violations > 0 )); then
  echo "ERROR: Public boundary scan failed with ${violations} pattern(s)."
  echo "Allowed public-restricted items must be removed before committing changes."
  exit 1
fi

echo "PASS: no forbidden private/public-boundary markers found."
