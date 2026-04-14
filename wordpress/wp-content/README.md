# Deprecated Repo Path

Do not edit code under `wordpress/wp-content` in this repository.

Canonical editable paths are:

- `wordpress/themes`
- `wordpress/plugins`
- `wordpress/uploads`

Runtime containers still use `/var/www/html/wp-content/*` internally, but source edits in git must use the canonical paths above.
