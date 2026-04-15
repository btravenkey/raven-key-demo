<!--
Copyright (c) 2026 RavenKey. All rights reserved.
Use of this source code is governed by the Business Source License 1.1
included in the LICENSE file at the root of this repository.
Author: RavenKey Engineering Team
-->
Ravenkey Village Portal Theme

This package is the upgraded portal version with:
- Custom Post Type: Villages
- Village directory page template
- Single village page template
- Archive gateway page template
- Collection type taxonomy
- Portal homepage focused on village history
- Omeka integration placeholders

Install:
1. Upload or copy the folder `ravenkey-theme-portal-pro` to `wp-content/themes/`
2. Activate "Ravenkey Village Portal"
3. Go to Settings > Permalinks and click Save once
4. Create pages with these slugs:
   - archive
   - villages (optional page using Village Directory template)
   - oral-histories
   - photographs
   - language
   - documents
   - contact
5. Set your homepage to a static page named Home
6. Add villages under the WordPress admin menu: Villages

Recommended first village:
- Nulato

Useful custom fields for village posts:
- ravenkey_region
- ravenkey_status
- ravenkey_omeka_url

Suggested next steps:
- Point each village page to its Omeka collection URL
- Add menu items for Villages, Archive, and category pages
- Create the Nulato village entry first
