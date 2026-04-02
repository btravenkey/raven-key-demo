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
   ```
2. Edit `.env` with project, region, database, and image settings.
3. Load secrets into Secret Manager:
   ```bash
   ./scripts/load-secrets-phase1.sh
   ```
4. Create or verify the phase-1  foundation:
   ```bash
   ./scripts/setup-gcp-phase1.sh
   ```
5. Build and push the application images:
   ```bash
   ./scripts/build-and-push-images.sh
   ```
6. Deploy the current `IMAGE_TAG` to the VMs:
   ```bash
   ./scripts/deploy-to-vms.sh
   ```

## Phase 1 Flow

1. `load-secrets-phase1.sh`
   Stores the WordPress and Omeka database passwords in Secret Manager.
   Generates WordPress salts in PHP `define(...)` format and an Omeka app secret.
2. `setup-gcp-phase1.sh`
   Enables required APIs.
3. `build-and-push-images.sh`
   Builds `linux/amd64` WordPress and Omeka images with `docker buildx`.
4. `deploy-to-vms.sh`
   Pulls the tagged images on the VMs and starts the containers with the current database settings and secrets.

## Verification

After deployment, verify:

- WordPress installer:
  `http://WORDPRESS_VM_IP/wp-admin/install.php`
- Omeka installer:
  `http://OMEKA_VM_IP/install`
- SSH access:
  ```bash
  ```
- Running containers:
  ```bash
  ```

## Notes

- `IMAGE_TAG` in `.env` controls which image tag `deploy-to-vms.sh` pulls.
- The VM startup script is intentionally minimal after recovery; deployment is driven by the repo scripts, not by boot-time image rebuilds.

## Portal Integration

The Ravenkey portal is intended to use WordPress as the public-facing site and Omeka S as the archive backend.

- WordPress plugin: `wordpress/plugins/ravenkey-archive-bridge/`
- Integration notes: `docs/portal-omeka-integration.md`
- Demo village data: `docs/alaska-demo-data.json`
- Omeka seed script: `scripts/seed-omeka-demo-data.py`
