# RavenKey LLC Platform

Local-first demo stack for the RavenKey LLC portal (WordPress) and archive (Omeka).

## Quick Start

```bash
git clone <REPO_URL>
cd ravenkey-platform
cp .env.dev.example .env.dev
# .env.dev is local-only and should be treated as a private file (not committed to git)
make demo-bootstrap
```

Open:
- `http://localhost:8090` (Portal)
- `http://localhost:8091` (Archive)

## Common Commands

```bash
make dev-up
make dev-down
make dev-logs
make dev-ps
make dev-rebuild
make dev-verify-links
make dev-verify-profile
make dev-verify-full
make demo-verify
```

## Deployment Profiles

Set `RAVENKEY_DEPLOYMENT_MODE` in `.env.dev`:

- `local`: full laptop demo (`localhost` URLs + local loopback proxy for WP health checks).
- `library_node`: client-side library node profile.
- `portal_host`: central host profile for receiving/surfacing synced client data.
- `saas_host`: fully hosted SaaS profile.

Validate profile wiring and portability assumptions:

```bash
make dev-verify-profile
```

This check validates:
- mode value + URL shape
- loopback proxy setting
- WordPress PHP version (`>= 8.3`)
- single-theme baseline (`ravenkey-theme-portal-institutional`)

## Credentials

Credentials come from restored snapshot data.

List WordPress admins:

```bash
docker exec ravenkey-wordpress-dev wp user list --role=administrator --field=ID --field=user_login --field=user_email --allow-root --path=/var/www/html
```

Reset a WordPress admin password:

```bash
docker exec ravenkey-wordpress-dev wp user update <wp_admin_login_or_id> --user_pass="ChangeMe123!" --skip-email --allow-root --path=/var/www/html
```

List Omeka global admins:

```bash
docker exec ravenkey-omeka-db-dev sh -lc "mysql -uroot -p'${OMEKA_DB_ROOT_PASSWORD}' omeka -e \"SELECT id, email, name, role FROM user WHERE role='global_admin';\""
```

## More Detail

- Full local runbook: `LAPTOP_DEMO_QUICKSTART.md`
- Compose setup: `docker/docker-compose.dev.yml`
- Bootstrap script: `scripts/bootstrap-local-demo.sh`
- E2E tests: `tests/e2e/`
- Full regression runner: `scripts/verify-full-e2e-regression.sh`

## Notes

- `make demo-bootstrap` is destructive to local dev volumes and runtime content.
- Public-repo boundary guardrails are enforced by `scripts/verify-public-boundaries.sh`
  and run automatically on every push/PR via GitHub Actions.

  Keep the repo free of:
  - private/local-only operations notes or placeholders,
  - internal cloud deployment details (Google Cloud, service account secrets, credential paths),
  - non-public development banner text,
  - and unrelated private project folders like `ravenkey-autonomous/`.

  Run before commit:
  ```bash
  make verify-public-boundaries
  ```

  Optional local pre-commit integration:
  ```bash
  pre-commit install
  ```

CI behavior for media assertions:
- `RAVENKEY_STRICT_OMEKA_MEDIA_CHECK` enables strict media-download assertions in E2E.
- Pipeline scripts pass this automatically from `CI` when available; for local strict runs:
  ```bash
  RAVENKEY_STRICT_OMEKA_MEDIA_CHECK=true make ... # any e2e-oriented script call
  ```

## Legal

- Software and official technical documentation in this repository are licensed under `BUSL-1.1`; see [LICENSE](LICENSE).
- RavenKey LLC names, logos, and brand assets are not granted under the software license; see [TRADEMARKS.md](TRADEMARKS.md).
- Demo/editorial/sample content may be subject to separate restrictions; see [CONTENT_LICENSE.md](CONTENT_LICENSE.md).
