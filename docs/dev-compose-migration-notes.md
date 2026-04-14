# Ravenkey Dev/Stage/Prod Compose Migration Notes

## Canonical directories

Use these paths consistently for all ongoing work:

- `wordpress/plugins` (editable code)
- `wordpress/themes` (editable code)
- `wordpress/uploads` (persistent data)
- `omeka/modules` (editable code)
- `omeka/themes` (editable code)
- `omeka/files` (persistent data)
- `omeka/config` (editable config)

Deprecated repo paths (no longer active editable sources):

- `wordpress/wp-content/themes`
- `wordpress/wp-content/plugins`

## Local dev routing

No hostname hacks are required.

- WordPress: `http://localhost:8080`
- Omeka: `http://localhost:8081`

Caddy dev routing is port-based:

- Caddy `:80` -> WordPress upstream
- Caddy `:8081` -> Omeka upstream

## Environment behavior

- `dev`: bind mounts for all editable code/config and persistent data folders above.
- `staging`: image-based app code; persistent volumes mounted for `wp-content/uploads`, `omeka/files`, and `omeka/config`.
- `prod`: image-based app code; persistent volumes mounted for `wp-content/uploads`, `omeka/files`, and `omeka/config`.

## Startup behavior toggles

- WordPress dev disables prune: `WORDPRESS_PRUNE_CONTENT=0`
- Omeka dev disables bundled sync: `OMEKA_SYNC_BUNDLED_ASSETS=0`
- Staging/prod keep immutable sync behavior enabled.

## Optional staging validation override

For temporary staging validation against checked-out code/config, use:

- `scripts/deploy.sh staging <tag> --staging-bind-root /path/to/checkout`

This maps:

- `wordpress/themes`, `wordpress/plugins`
- `omeka/themes`, `omeka/modules`, `omeka/config`

Do not use this override in production.
