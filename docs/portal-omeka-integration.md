# Portal to Omeka Integration

## Content model

For the Ravenkey platform, use:

- WordPress as the public-facing portal
- Omeka S as the archival system of record
- Omeka item sets for community-level collections
- `dcterms:spatial` for the public-facing village/community label
- `dcterms:identifier` for the canonical village key used in integrations
- `dcterms:type` for record-type filtering and display

This keeps archival authority in Omeka while letting the portal surface curated community content by API.

The shared metadata model is documented in:

- `docs/metadata-model.md`

## WordPress plugin

The plugin lives at:

- `wordpress/plugins/ravenkey-archive-bridge/ravenkey-archive-bridge.php`

Mobile auth reference:

- `docs/mobile-auth-api.md`

It provides:

- a settings page under `Settings > Ravenkey Archive Bridge`
- Omeka API configuration
- shortcodes for archive items, item sets, village showcases, and search handoff
- item queries by canonical village key and record type

## API credential model

The bridge uses two Omeka API credential sets:

- `api_key_identity` + `api_key_credential`: read operations
- `publish_api_key_identity` + `publish_api_key_credential`: write operations (staff create/review + provisioning)

Important:

- publish operations no longer fall back to read keys
- if publish keys are missing, the bridge returns a clear configuration error instead of an Omeka permission denial
- deploy-time sync can populate these values from Secret Manager using:
  - `RAVENKEY_READ_API_KEY_IDENTITY_SECRET_NAME`
  - `RAVENKEY_READ_API_KEY_CREDENTIAL_SECRET_NAME`
  - `RAVENKEY_PUBLISH_API_KEY_IDENTITY_SECRET_NAME`
  - `RAVENKEY_PUBLISH_API_KEY_CREDENTIAL_SECRET_NAME`

### Shortcodes

- `[ravenkey_omeka_items village_key="nulato" limit="6"]`
- `[ravenkey_omeka_items village_key="nulato" record_type="Oral History" limit="3"]`
- `[ravenkey_omeka_item_sets limit="6"]`
- `[ravenkey_omeka_village_showcase village_key="nulato" limit="4"]`
- `[ravenkey_omeka_search_form]`

Editorial reference:

- `docs/omeka-admin-runbook.md`

## Demo data

The demo fixture lives at:

- `docs/alaska-demo-data.json`

It contains an example community:

- Nulato

The seed script lives at:

- `scripts/seed-omeka-demo-data.py`

Example usage:

```bash
python3 scripts/seed-omeka-demo-data.py \
  --base-url http://104.155.130.7 \
  --key-identity YOUR_KEY_IDENTITY \
  --key-credential YOUR_KEY_CREDENTIAL
```

## Recommended rollout

1. Finish WordPress and Omeka installer setup in the browser.
2. Create an Omeka API key for a user allowed to create item sets and items.
3. Run the demo-data seed script.
4. Install or copy the WordPress plugin into the active WordPress instance.
5. Configure the plugin with the Omeka API base URL.
6. Add the shortcodes to portal pages for village landing pages and featured archive sections.
