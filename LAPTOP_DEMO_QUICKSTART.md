# Laptop Demo Setup (Local-First)

Use this workflow to run RavenKey LLC locally with no external cloud dependency.

## 1) Download the repository

```bash
git clone <REPO_URL>
cd ravenkey-platform
git checkout main
```

## 2) Prerequisites

- Docker + Docker Compose
- Bash
- Git
- Node.js + npm (for Playwright e2e checks)

## 3) Configure local env

```bash
cp .env.dev.example .env.dev
```

Confirm local ports in `.env.dev`:
- `DEV_WORDPRESS_HTTP_PORT=8090`
- `DEV_OMEKA_HTTP_PORT=8091`

Confirm local deployment mode in `.env.dev`:
- `RAVENKEY_DEPLOYMENT_MODE=local`
- `RAVENKEY_ENABLE_LOCAL_LOOPBACK_PROXY=auto`

## 4) Build and run from local snapshots

```bash
./scripts/bootstrap-local-demo.sh --env-file .env.dev --yes
```

Success URLs:
- WordPress: `http://localhost:8090`
- Omeka: `http://localhost:8091`

## 5) Faster rerun commands

```bash
make demo-bootstrap
make demo-verify
make dev-verify-profile
make dev-verify-full
```

## 6) Web app login credentials

WordPress/Omeka users come from restored snapshot data.

List WordPress admins:

```bash
docker exec ravenkey-wordpress-dev wp user list --role=administrator --field=ID --field=user_login --field=user_email --allow-root --path=/var/www/html
```

Reset a WordPress admin password for demo use:

```bash
docker exec ravenkey-wordpress-dev wp user update <wp_admin_login_or_id> --user_pass="ChangeMe123!" --skip-email --allow-root --path=/var/www/html
```

List Omeka global admins:

```bash
docker exec ravenkey-omeka-db-dev sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' omeka -e \"SELECT id, email, name, role FROM user WHERE role='global_admin';\""
```

## 7) Snapshot assumptions for temp data

The bootstrap restore uses:
- `backups/live-snapshot-*` as primary source
- `backups/dev-refresh-*` for Omeka media gap backfill when needed

## 8) Stop local stack

```bash
make dev-down
```
