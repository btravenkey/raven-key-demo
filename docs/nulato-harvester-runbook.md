<!--
Copyright (c) 2026 RavenKey LLC. All rights reserved.
Use of this source code is governed by the Business Source License 1.1
included in the LICENSE file at the root of this repository.
Author: RavenKey LLC
-->
# Nulato Harvester Runbook

## Purpose

`scripts/harvest-nulato-archive.py` discovers verifiable Nulato-related archive records from public institutional APIs, normalizes them to the RavenKey metadata model, and writes a review manifest before anything is imported into Omeka.

The tool is intentionally conservative:

- discovered records start as `review_status: needs_review`
- Omeka import only imports `review_status: approved` records by default
- media is treated as metadata-only until rights are cleared
- every candidate keeps a source URL, provider, rights note, and reuse recommendation

## Discover candidates

Run:

```sh
python3 scripts/harvest-nulato-archive.py discover
```

Default output:

```txt
ravenkey-autonomous/05-status/nulato-harvest-manifest.json
```

The default provider list is:

- Library of Congress
- Internet Archive
- National Archives, when `NARA_API_KEY` is set
- Smithsonian Open Access, when `SMITHSONIAN_API_KEY` is set

Optional API keys:

```sh
export NARA_API_KEY="..."
export SMITHSONIAN_API_KEY="..."
```

## Editorial review

Open the manifest and review each record.

Approve only records that are relevant to Nulato and have acceptable rights/provenance:

```json
"review_status": "approved"
```

Leave uncertain records as:

```json
"review_status": "needs_review"
```

Use `reuse_recommendation` to decide whether RavenKey should mirror media or keep a metadata-only source link.

## Download cleared media

After records are approved and rights are cleared:

```sh
python3 scripts/harvest-nulato-archive.py download-media
```

This downloads media for approved records only. The manifest is updated with local paths and SHA-256 checksums.

## Import approved records into Omeka

Dry-run first:

```sh
python3 scripts/harvest-nulato-archive.py import-omeka \
  --manifest ravenkey-autonomous/05-status/nulato-harvest-manifest.json \
  --base-url http://localhost:8080 \
  --key-identity "$OMEKA_KEY_IDENTITY" \
  --key-credential "$OMEKA_KEY_CREDENTIAL" \
  --dry-run
```

Write private review items:

```sh
python3 scripts/harvest-nulato-archive.py import-omeka \
  --manifest ravenkey-autonomous/05-status/nulato-harvest-manifest.json \
  --base-url http://localhost:8080 \
  --key-identity "$OMEKA_KEY_IDENTITY" \
  --key-credential "$OMEKA_KEY_CREDENTIAL"
```

Only use `--public` after editorial approval.

Only use `--attach-remote-media` when media reuse is cleared.

## Verification

Run:

```sh
scripts/check-nulato-harvester.sh
```

The check compiles the Python script, performs a small discovery run against no-key providers, and validates the manifest shape.
