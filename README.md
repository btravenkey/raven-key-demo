# Ravenkey Platform - Phase 1

Phase 1 -first stack for:
- Public portal
- Archive application
- Secret Manager
- Compute Engine deployment

## Structure

- `docker/` Dockerfiles
- `wordpress/` custom plugins/themes
- `omeka/` Omeka config/modules/themes
- `deploy/` environment deployment assets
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

## Local Compose Dev Loop

Use the compose-based local workflow for fast PHP iteration:

1. Copy the local env template:
   ```bash
   cp .env.dev.example .env.dev
   ```
2. Start local dev:
   ```bash
   make dev-up
   ```
3. Open:
   - `http://localhost:8090` (WordPress)
   - `http://localhost:8091` (Omeka)

### Laptop demo bootstrap

To rebuild a complete local demo from the committed snapshot artifacts and run verification:

```bash
make demo-bootstrap
```

This will:

- rebuild the local Docker images
- restore WordPress + Omeka SQL/content from `backups/live-snapshot-*`
- rewrite URLs for localhost
- run backend verification
- run Playwright end-to-end tests

If you only want to re-check an already-running local stack:

```bash
make demo-verify
```

Canonical local directories are:

- `wordpress/plugins`
- `wordpress/themes`
- `wordpress/uploads`
- `omeka/modules`
- `omeka/themes`
- `omeka/files`
- `omeka/config`

Deprecated repo paths:

- `wordpress/wp-content/themes`
- `wordpress/wp-content/plugins`

Detailed migration/path notes: `docs/dev-compose-migration-notes.md`.

## Recommended Pipeline

Use explicit environment overlays and promote in order:

1. `dev`
2. `staging`
3. `production`

Create these files from the examples and fill in the matching VM names and URLs:

- `deploy/environments/dev.env`
- `deploy/environments/staging.env`
- `deploy/environments/production.env`


```bash
./scripts/deploy-environment.sh dev build
```

Promote a known image tag into staging:

```bash
./scripts/deploy-environment.sh staging promote 20260403-095226
```

Promote only a staging-validated tag into production:

```bash
./scripts/deploy-environment.sh production promote 20260403-095226
```

Create a dedicated mobile tester account instead of using the primary administrator:

```bash
./scripts/ensure-mobile-test-user.sh staging ravenkey_mobile_tester mobile-tester@ravenkey.org ChangeMeNow123! editor
```

Detailed operator guidance is in:

- `docs/release-pipeline.md`

## Backup and restore

Create a full production snapshot:

```bash
./scripts/backup-live-stack.sh
```

Restore a snapshot onto the current running stack:

```bash
./scripts/restore-live-stack.sh <timestamp> --yes
```

Detailed operator instructions are in:

- `docs/backup-restore-runbook.md`
- `docs/omeka-gcs-media-storage.md`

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
5. `deploy-environment.sh`
   Applies an environment overlay and runs `build`, `deploy`, `smoke`, or `promote` for `dev`, `staging`, or `production`.
6. `smoke-test-mobile-api.sh`
   Verifies the mobile auth and review routes before promotion.

## Verification

After deployment, verify:

- WordPress public app:
  `http://WORDPRESS_VM_IP/`
- Omeka public app:
  `http://OMEKA_VM_IP/`
- Omeka admin login:
  `http://OMEKA_VM_IP/login`
- SSH access:
  ```bash
  ```
- Running containers:
  ```bash
  ```

Notes:

- Use `/` for WordPress health checks and load balancer monitoring.
- Use `/install` for Omeka only during first-time setup. After Omeka is installed, `/install` can return an authorization error and should not be used for monitoring or load balancer health checks.
- Validate mobile login, session, review queue, and publish routes in `dev` and `staging` before promoting to production.

## Notes

- `IMAGE_TAG` in `.env` controls which image tag `deploy-to-vms.sh` pulls.
- `ENV_FILE` can be used to overlay `.env` with environment-specific values.
- Omeka media can be switched to environment-specific GCS buckets via `OMEKA_MEDIA_STORAGE_DRIVER=gcs` in environment overlays.
- The VM startup script is intentionally minimal after recovery; deployment is driven by the repo scripts, not by boot-time image rebuilds.
- BETA access lock can be enabled with `RAVENKEY_BETA_LOCK_ENABLED=1` to require login on WordPress and Omeka public pages.

## BETA Access Gate

- Set `RAVENKEY_BETA_LOCK_ENABLED=1` in an environment overlay to force unauthenticated users to login before browsing WordPress or Omeka public routes.
- WordPress uses a branded login page at `/beta-login/` and authenticates with native WordPress sessions.
- Omeka keeps native Omeka authentication and branded login styling while preserving redirect-back after login.
- Set `RAVENKEY_BETA_LOCK_ENABLED=0` to disable the gate for public launch.
- Full implementation details and validation steps: `docs/beta-access-gate.md`.

## Portal Integration

The Ravenkey portal uses a public site plus a separate archive service behind the scenes.

- Archive bridge plugin: `wordpress/plugins/ravenkey-archive-bridge/`
- Integration notes: `docs/portal-omeka-integration.md`
- Demo village data: `docs/alaska-demo-data.json`
- Archive seed script: `scripts/seed-omeka-demo-data.py`
