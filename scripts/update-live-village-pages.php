#!/usr/bin/env php
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
<?php

declare(strict_types=1);

require '/var/www/html/wp-load.php';

$pages = [
    'nulato' => <<<HTML
<p>Nulato is the first fully connected village page in Ravenkey, linking public interpretation with published archive records.</p>

[ravenkey_omeka_village_showcase village_key="nulato" community="Nulato" limit="4" heading="Nulato"]

[ravenkey_omeka_items village_key="nulato" record_type="Oral History" limit="3" heading="Oral Histories"]

[ravenkey_omeka_items village_key="nulato" record_type="Document" limit="3" heading="Documents"]

<p><a href="https://archive.ravenkey.org/s/archive/item">Search the archive</a></p>
HTML,
    ],
];

foreach ($pages as $slug => $content) {
    $page = get_page_by_path($slug, OBJECT, 'page');
    if (!$page) {
        fwrite(STDERR, "missing:$slug\n");
        continue;
    }

    wp_update_post([
        'ID' => $page->ID,
        'post_content' => $content,
    ]);

    echo "updated:$slug:$page->ID\n";
}
