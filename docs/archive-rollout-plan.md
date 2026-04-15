<!--
Copyright (c) 2026 RavenKey. All rights reserved.
Use of this source code is governed by the Business Source License 1.1
included in the LICENSE file at the root of this repository.
Author: RavenKey Engineering Team
-->
# Archive Rollout Plan

## Phase 1: Shared Metadata Foundation

Current implementation priority:

- define a stable Ravenkey metadata model
- move WordPress to archive linking by village key instead of display name
- enrich demo archive content so later search and browse work can build on consistent fields

Completed in this phase should include:

- metadata model documentation
- canonical village key support in the WordPress bridge
- village template integration using the canonical key
- richer Omeka demo fixture and seed script fields

## Phase 2: Archive Discovery

Next implementation target after the metadata foundation:

- browse filters for village, record type, and subject
- stronger item page emphasis on key metadata
- collection-level landing patterns

Current implementation status:

- village browse filtering is live
- record-type filtering is now part of the archive browse UI
- village pages in WordPress can surface multiple archive sections by record type

## Phase 3: Portal Integration

After search and browse structure are stable:

- dynamic archive blocks on village pages
- featured records and collections on WordPress pages
- reusable recent-items and collection modules

## Phase 4: Editorial Workflow

Operational improvements:

- short admin runbooks
- required field guidance
- import tooling for repeatable item creation

Current internal docs:

- `docs/omeka-admin-runbook.md`

## Phase 5: Governance and Verification

Longer-term hardening:

- publication workflow and review checks
- analytics and monitoring
- regression checks for archive integration paths
