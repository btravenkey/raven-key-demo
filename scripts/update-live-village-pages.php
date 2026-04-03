#!/usr/bin/env php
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
    'unalakleet' => <<<HTML
<p>Unalakleet highlights language, education, and coastal community records published through the archive.</p>

[ravenkey_omeka_village_showcase village_key="unalakleet" community="Unalakleet" limit="4" heading="Unalakleet"]

[ravenkey_omeka_items village_key="unalakleet" record_type="Audio" limit="3" heading="Language and Audio"]

[ravenkey_omeka_items village_key="unalakleet" record_type="Newsletter" limit="3" heading="Newsletters and School Records"]

<p><a href="https://archive.ravenkey.org/s/archive/item">Search the archive</a></p>
HTML,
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
