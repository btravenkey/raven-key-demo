# Ravenkey Platform - Phase 1

Phase 1 -first stack for:
- WordPress portal
- Omeka-S archive
- Secret Manager
- Compute Engine deployment

## Structure

- `docker/` Dockerfiles
- `wordpress/` custom plugins/themes
- `omeka/` Omeka config/modules/themes
- `deploy/` production deployment assets
- `scripts/` bootstrap, deploy, backup, restore
- `docs/` architecture and runbooks

## Quick start

1. Copy env file:
   ```bash
   cp .env.example .env
