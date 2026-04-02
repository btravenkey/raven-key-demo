# Portal to Omeka Integration

## Content model

For the Ravenkey platform, use:

- WordPress as the public-facing portal
- Omeka S as the archival system of record
- Omeka item sets for community-level collections
- `dcterms:spatial` on items to represent the village/community name

This keeps archival authority in Omeka while letting the portal surface curated community content by API.

## WordPress plugin

The plugin lives at:

- `wordpress/plugins/ravenkey-archive-bridge/ravenkey-archive-bridge.php`

It provides:

- a settings page under `Settings > Ravenkey Archive Bridge`
- Omeka API configuration
- shortcodes for archive items, item sets, community showcases, and search handoff

### Shortcodes

- `[ravenkey_omeka_items community="Nulato" limit="6"]`
- `[ravenkey_omeka_item_sets limit="6"]`
- `[ravenkey_omeka_community_showcase community="Unalakleet" limit="4"]`
- `[ravenkey_omeka_search_form]`

## Demo data

The demo fixture lives at:

- `docs/alaska-demo-data.json`

It contains two example communities:

- Nulato
- Unalakleet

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
