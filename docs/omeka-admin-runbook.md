# Omeka Admin Runbook

## Purpose

This runbook covers the minimum Ravenkey editorial workflow for keeping Omeka archive records aligned with the public portal and archive filters.

## Required metadata for village collections

For each village item set, confirm these public fields are present:

- `dcterms:title`
- `dcterms:description`
- `dcterms:spatial`
- `dcterms:identifier`
- `dcterms:subject`

Use these meanings:

- `dcterms:spatial`: public village name, for example `Nulato`
- `dcterms:identifier`: canonical village key, for example `nulato`
- `dcterms:subject`: region or theme

## Required metadata for items

For each public item, confirm these public fields are present:

- `dcterms:title`
- `dcterms:description`
- `dcterms:spatial`
- `dcterms:identifier`
- `dcterms:type`
- `dcterms:date`
- `dcterms:rights`
- `dcterms:creator`
- `dcterms:contributor` when known
- `dcterms:subject`

Use these meanings:

- `dcterms:spatial`: public village name
- `dcterms:identifier`: canonical village key used by Ravenkey integrations
- `dcterms:type`: public record type, for example `Photograph`, `Oral History`, `Document`, `Audio`
- `dcterms:date`: source or item date when known
- `dcterms:rights`: rights or access statement

## Upload media to an item

1. Sign in at `https://archive.ravenkey.org/admin`
2. Open `Items`
3. Open the target item
4. Open the `Media` tab
5. Choose `Add new media`
6. Upload the file
7. Save the item

Result:

- The public item page uses the real media
- The public browse card uses the real thumbnail
- Theme placeholders stop appearing for that item
- Media-level ingest metadata is auto-populated:
  - `original filename`
  - `normalized filename`
  - `SHA-256 checksum`
  - `media category`

## Ingest metadata notes (operators)

- `normalized filename` is a stable system identifier (`nul-<type>-YYYYMMDD-XXX`), not a descriptive title.
- Keep descriptive/contextual information in regular metadata fields (`dcterms:title`, `dcterms:description`, etc.).
- `original filename` is intentionally preserved for source lineage.
- Checksum and naming metadata are stored on each **media** record, not on the item template.
- If an item has multiple media attachments, each media gets its own checksum and normalized filename.

## Create or edit a village item set

1. Open `Item sets`
2. Create a new item set or open an existing one
3. Fill in `Title`, `Description`, `Spatial Coverage`, and `Identifier`
4. Keep the identifier stable and lowercase
5. Save

## Create or edit an item

1. Open `Items`
2. Create a new item or open an existing one
3. Add the item to the correct item set
4. Fill in the required metadata fields above
5. Upload media if available
6. Save

## Canonical village keys

Current demo keys:

- `nulato`

Do not change the identifier value casually once it is used on public village pages.

## Verification checklist

After editing public content, verify:

1. The item appears on the correct village page in WordPress
2. The item appears under the correct village chip in Omeka browse
3. The item page shows the expected metadata and media
4. The item set page only shows records for that village
5. For newly uploaded media, admin media show/edit views display:
   - original filename
   - normalized filename
   - SHA-256 checksum
   - media category

## Current demo record types

Current public demo values:

- `Photograph`
- `Oral History`
- `Document`
- `Poster`
- `Audio`
- `Newsletter`
