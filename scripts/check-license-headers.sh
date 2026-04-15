#!/usr/bin/env bash
# Copyright (c) 2026 RavenKey. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey Engineering Team
set -euo pipefail

COPYRIGHT_PATTERN='Copyright \(c\) 2026 RavenKey'
AUTHOR_PATTERN='Author:'

is_commentable_file() {
  local path="$1"
  local name
  name="$(basename "$path")"

  case "$path" in
    *.png|*.jpg|*.jpeg|*.gif|*.webp|*.ico|*.pdf|*.zip|*.gz|*.tar|*.tgz|*.mp3|*.mp4|*.wav)
      return 1
      ;;
    *.json)
      return 1
      ;;
  esac

  case "$path" in
    *.sh|*.php|*.phtml|*.css|*.js|*.sql|*.ini|*.yml|*.yaml|*.md|*.txt|*.svg)
      return 0
      ;;
  esac

  case "$name" in
    Dockerfile|Caddyfile|.gitignore|*.env|*.example)
      return 0
      ;;
  esac

  return 1
}

main() {
  local -a files=()
  local missing=0

  if (( $# > 0 )); then
    files=("$@")
  else
    while IFS= read -r line; do
      files+=("$line")
    done < <(git ls-files)
  fi

  if (( ${#files[@]} == 0 )); then
    echo "No files provided for header check."
    exit 0
  fi

  for file in "${files[@]}"; do
    [[ -f "$file" ]] || continue
    is_commentable_file "$file" || continue

    if ! rg -q "$COPYRIGHT_PATTERN" "$file"; then
      echo "Missing copyright header: $file"
      missing=$((missing + 1))
      continue
    fi

    if ! rg -q "$AUTHOR_PATTERN" "$file"; then
      echo "Missing author line: $file"
      missing=$((missing + 1))
      continue
    fi
  done

  if (( missing > 0 )); then
    echo "Header check failed: $missing file(s) missing required header metadata."
    exit 1
  fi

  echo "Header check passed."
}

main "$@"
