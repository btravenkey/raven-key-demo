# Laptop Demo Setup (Local-First)

Use this workflow to run the app on a laptop with no external cloud dependency, using the repository's local snapshot data.

## 1) Download the repository

```bash
# Clone your repo

git clone <REPO_URL>
cd ravenkey-platform

# Check out the latest hardened local-demo branch
# (this branch has the parity fixes and laptop bootstrap script)
git checkout codex/portal-parity-hardening
```

If `<REPO_URL>` is already known, substitute it with your private remote URL.

## 2) Prerequisites

- Docker + Docker Compose
- Bash
- Git
- (Optional) Node.js + npm for local e2e checks only (the bootstrap script can install Playwright deps if missing)

## 3) Configure local env

Create your local environment file from the example:

```bash
cp .env.dev.example .env.dev
```

Then open `.env.dev` and confirm:

- `DEV_WORDPRESS_HTTP_PORT` is `8090` (or set a free port)
- `DEV_OMEKA_HTTP_PORT` is `8091` (or set a free port)
- Database and service credentials are set to local values

### Default credentials in `.env.dev`

Those are database/container credentials only (not WordPress admin credentials):

- `WORDPRESS_DB_USER=wordpress`
- `WORDPRESS_DB_PASSWORD=change-me-wordpress`
- `WORDPRESS_DB_ROOT_PASSWORD=change-me-wordpress-root`
- `OMEKA_DB_USER=omeka`
- `OMEKA_DB_PASSWORD=change-me-omeka`
- `OMEKA_DB_ROOT_PASSWORD=change-me-omeka-root`

## 4) Build and run from local snapshots

From the repo root, run:

```bash
./scripts/bootstrap-local-demo.sh --env-file .env.dev --yes
```

What this does:

- Resets local dev volumes and content directories
- Builds local WordPress and Omeka images
- Starts the dev compose stack
- Restores data from the latest committed snapshot under `backups/live-snapshot-*`
- Rewrites URLs for localhost (`8090`/`8091`)
- Runs backend verification
- Installs and runs Playwright e2e tests

A successful run should result in:

- WordPress: `http://localhost:8090`
- Omeka: `http://localhost:8091`

## 5) If you want a faster rerun

Use Makefile targets:

```bash
make demo-bootstrap
make demo-verify
```

### Web app user login credentials

- WordPress/Omeka admin usernames are loaded from the restored snapshot data.
- A quick safe way to discover the WordPress admin user is:

```bash
docker exec ravenkey-wordpress-dev wp user list --role=administrator --field=ID --field=user_login --field=user_email --allow-root --path=/var/www/html
```

- If you want to force a local admin password for demos, run:

```bash
docker exec ravenkey-wordpress-dev wp user update <wp_admin_login_or_id> --user_pass="ChangeMe123!" --skip-email --allow-root --path=/var/www/html
```

- Omeka admin accounts are stored in the `user` table inside `omeka` DB (for local demos, use:

```bash
docker exec ravenkey-omeka-db-dev sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' omeka -e \"SELECT id, email, name, role FROM user WHERE role='global_admin';\""
```

and use the WordPress admin path for day-to-day local demo access when possible.

## 6) Snapshot assumptions for "current temp data"

The demo uses on-disk snapshot artifacts already in this repo:

- `backups/live-snapshot-*` (primary restore source)
- `backups/dev-refresh-*` (used to backfill missing original media when needed)

If you replace these backups in future, point by default to the latest `live-snapshot-*` directory.

## 7) Stopping everything

```bash
make dev-down
```

## 8) Notes

- If other services are already using ports 8090/8091, change ports in `.env.dev` first.
- To avoid touching image rebuild, use `--skip-rebuild` after images are already built:

```bash
./scripts/bootstrap-local-demo.sh --env-file .env.dev --yes --skip-rebuild
```
