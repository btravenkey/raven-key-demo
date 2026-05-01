#!/usr/bin/env bash
# Copyright (c) 2026 RavenKey LLC. All rights reserved.
# Use of this source code is governed by the Business Source License 1.1
# included in the LICENSE file at the root of this repository.
# Author: RavenKey LLC
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT="$ROOT/ravenkey-autonomous/05-status/nulato-harvest-check.json"

python3 -m py_compile "$ROOT/scripts/harvest-nulato-archive.py"
python3 "$ROOT/scripts/harvest-nulato-archive.py" discover \
  --providers loc,internet_archive \
  --limit 3 \
  --out "$OUT"

python3 - "$OUT" <<'PY'
import json
import sys
from pathlib import Path

manifest = json.loads(Path(sys.argv[1]).read_text())
if manifest.get("mode") != "discovery_manifest":
    raise SystemExit("manifest_mode_invalid")
if manifest.get("village", {}).get("village_key") != "nulato":
    raise SystemExit("manifest_village_key_invalid")
if "records" not in manifest:
    raise SystemExit("manifest_records_missing")
for record in manifest["records"]:
    for key in ("candidate_id", "review_status", "provider", "source_url", "title", "rights", "media"):
        if key not in record:
            raise SystemExit(f"record_key_missing:{key}")
    if record["review_status"] != "needs_review":
        raise SystemExit("record_review_status_invalid")
print("NULATO_HARVESTER_CHECK_PASS")
PY
