<!--
Copyright (c) 2026 RavenKey. All rights reserved.
Use of this source code is governed by the Business Source License 1.1
included in the LICENSE file at the root of this repository.
Author: RavenKey Engineering Team
-->
# Ravenkey Metadata Model

## Purpose

This model defines the minimum shared metadata needed for Ravenkey to keep WordPress village pages, Omeka archive records, and future filters aligned.

The immediate goal is stability:

- WordPress should link to archive content by a canonical village key, not by display text.
- Omeka should remain the archival system of record.
- Public browse, village pages, and future collection features should all rely on the same field meanings.

## Canonical village identity

Each village must have:

- a human display name, for example `Nulato`
- a canonical village key, for example `nulato`

Rules for the canonical village key:

- lowercase ASCII
- hyphen-safe slug format
- stable over time
- reused in WordPress post metadata, Omeka item sets, Omeka items, and future integrations

## Omeka field usage

### Item sets

Use Omeka item sets as the collection-level record for a village or other curated archive grouping.

Minimum item set fields:

- `dcterms:title`: public collection title
- `dcterms:description`: collection summary
- `dcterms:spatial`: public-facing village name
- `dcterms:identifier`: canonical village key
- `dcterms:subject`: regional or thematic context

### Items

Minimum item fields:

- `dcterms:title`: record title
- `dcterms:description`: public summary
- `dcterms:spatial`: public-facing village name
- `dcterms:identifier`: canonical village key
- `dcterms:type`: record type, for example `Photograph` or `Oral History`
- `dcterms:date`: item or source date when known
- `dcterms:rights`: rights or access statement
- `dcterms:creator`: originating creator when known
- `dcterms:contributor`: contributor, donor, interviewer, or uploader when useful
- `dcterms:subject`: topical subject

## WordPress field usage

For village posts in WordPress:

- `post_title`: public village name
- `post_name`: WordPress slug
- `ravenkey_village_key`: canonical village key
- `ravenkey_region`: display region
- `ravenkey_status`: display status
- `ravenkey_omeka_url`: optional direct archive URL

If `ravenkey_village_key` is missing, the theme may fall back to the WordPress post slug temporarily, but editors should treat the explicit metadata key as canonical.

## Integration rules

- Archive queries from WordPress should filter by canonical village key first.
- Public labels should come from human-facing fields like `dcterms:spatial`, not from the key.
- Record type filters should use `dcterms:type`.
- Future featured-content and import tooling should preserve the canonical village key unchanged.

## Demo values

Current demo village keys:

- `nulato`
