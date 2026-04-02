#!/usr/bin/env php
<?php

declare(strict_types=1);

require '/var/www/html/wp-load.php';
require_once '/var/www/html/wp-admin/includes/plugin.php';
require_once '/var/www/html/wp-admin/includes/nav-menu.php';

$archiveBase = 'https://archive.ravenkey.org';

activate_plugin('ravenkey-archive-bridge/ravenkey-archive-bridge.php');
switch_theme('ravenkey-theme-portal-pro');

$bridgeOptions = get_option('ravenkey_archive_bridge_options', []);
$bridgeOptions = wp_parse_args(
    is_array($bridgeOptions) ? $bridgeOptions : [],
    [
        'api_base_url' => $archiveBase,
        'site_slug' => 'archive',
        'community_property_term' => 'dcterms:spatial',
        'search_path' => '/s/archive/item',
        'cache_ttl' => 300,
        'api_key_identity' => '',
        'api_key_credential' => '',
    ]
);
$bridgeOptions['api_base_url'] = $archiveBase;
update_option('ravenkey_archive_bridge_options', $bridgeOptions);

function upsert_page(array $page): int
{
    $existing = get_page_by_path($page['slug'], OBJECT, 'page');
    $postarr = [
        'post_title' => $page['title'],
        'post_name' => $page['slug'],
        'post_content' => $page['content'],
        'post_excerpt' => $page['excerpt'] ?? '',
        'post_status' => 'publish',
        'post_type' => 'page',
    ];

    if ($existing) {
        $postarr['ID'] = $existing->ID;
        $id = wp_update_post($postarr, true);
    } else {
        $id = wp_insert_post($postarr, true);
    }

    if (is_wp_error($id)) {
        fwrite(STDERR, "Failed to upsert page {$page['slug']}: {$id->get_error_message()}\n");
        exit(1);
    }

    return (int) $id;
}

function archive_search_url(string $community = ''): string
{
    $base = 'https://archive.ravenkey.org/s/archive/item';
    if ($community === '') {
        return $base;
    }

    return $base . '?' . http_build_query([
        'property' => [
            [
                'joiner' => 'and',
                'property' => 'dcterms:spatial',
                'type' => 'eq',
                'text' => $community,
            ],
        ],
    ]);
}

function upsert_village(array $village): int
{
    $existing = get_page_by_path($village['slug'], OBJECT, 'village');
    $postarr = [
        'post_title' => $village['title'],
        'post_name' => $village['slug'],
        'post_content' => $village['content'],
        'post_excerpt' => $village['excerpt'],
        'post_status' => 'publish',
        'post_type' => 'village',
    ];

    if ($existing) {
        $postarr['ID'] = $existing->ID;
        $id = wp_update_post($postarr, true);
    } else {
        $id = wp_insert_post($postarr, true);
    }

    if (is_wp_error($id)) {
        fwrite(STDERR, "Failed to upsert village {$village['slug']}: {$id->get_error_message()}\n");
        exit(1);
    }

    update_post_meta($id, 'ravenkey_status', $village['status']);
    update_post_meta($id, 'ravenkey_region', $village['region']);
    update_post_meta($id, 'ravenkey_omeka_url', $village['omeka_url']);
    update_post_meta($id, 'ravenkey_portal_url', $village['portal_url']);

    return (int) $id;
}

$pages = [
    [
        'title' => 'About Ravenkey',
        'slug' => 'about',
        'excerpt' => 'Overview of Ravenkey for foundations, tribal partners, and public-sector grantmakers.',
        'content' => <<<HTML
<p>Ravenkey is building a village-centered digital history and archive platform that helps tribal communities present public history in their own voice while connecting approved archival materials through a structured archive layer.</p>
<h2>What Ravenkey is doing</h2>
<p>Ravenkey combines a public-facing portal with a structured archive so village pages, historical interpretation, photographs, oral histories, language materials, and records can live in one clear public experience.</p>
<ul>
  <li>Create distinct public pages for individual villages instead of flattening all content into one generic archive.</li>
  <li>Connect storytelling, context, and community interpretation to searchable archival records.</li>
  <li>Support phased growth so one village can launch well first, then additional communities can be added over time.</li>
  <li>Build a durable technical foundation for metadata, permissions review, and long-term stewardship.</li>
</ul>
<h2>Why this matters</h2>
<p>Many community records are hard to discover, scattered across systems, or presented without enough local context. Ravenkey is designed to reduce that gap by making village history easier to find, understand, and steward responsibly.</p>
<ul>
  <li>Families and community members need a clearer path to photographs, interviews, documents, and language materials.</li>
  <li>Tribal organizations need infrastructure that can grow without requiring a custom rebuild for each village.</li>
  <li>Funders and public partners need a model that ties cultural visibility, archival access, and practical sustainability together.</li>
</ul>
<h2>How the model works</h2>
<p>Ravenkey starts with a strong public portal experience and connects it to an archival backend built for structured collections.</p>
<ul>
  <li><strong>Public portal:</strong> public village pages, narrative context, featured pathways, and partner-facing communication.</li>
  <li><strong>Archive layer:</strong> item-level records, metadata, collections, search, and long-term archival organization.</li>
  <li><strong>Village-specific pathways:</strong> each community can have its own entry point, featured collections, and archive views.</li>
  <li><strong>Incremental rollout:</strong> Ravenkey can launch one community, refine process and governance, then onboard others.</li>
</ul>
<h2>Current demonstration</h2>
<p>The current demonstration begins with Nulato and related archive pathways to show how a village-centered model can work in practice. The structure is designed to expand to additional communities such as Unalakleet and others as partnerships, content, and review processes mature.</p>
<h2>Why foundations and federal grant partners may care</h2>
<p>Ravenkey is not just a website project. It is a reusable community-history infrastructure model that supports cultural preservation, public access, local storytelling, and institutionally credible archival practice.</p>
<ul>
  <li>Preservation: brings vulnerable cultural materials into a more durable stewardship framework.</li>
  <li>Access: gives communities and the public a clearer route into approved records and collections.</li>
  <li>Capacity building: creates a repeatable method for onboarding additional villages over time.</li>
  <li>Public value: strengthens education, cultural continuity, and place-based historical understanding.</li>
</ul>
<h2>What support enables</h2>
<p>Support from foundations, tribal partners, and federal programs can help Ravenkey expand village onboarding, strengthen archival workflows, improve metadata and permissions review, and sustain the long-term operations needed for a trusted public platform.</p>
<p>Ravenkey is intended to grow as a respectful, community-centered system for preserving and presenting village history in ways that are visible, usable, and sustainable.</p>
HTML,
    ],
    [
        'title' => 'Archive',
        'slug' => 'archive',
        'excerpt' => 'Gateway page connecting the Ravenkey portal to the public archive.',
        'content' => <<<HTML
<p>The archive gateway connects the public Ravenkey portal to the archive and gives visitors a clear path into searchable records and published collections.</p>
<p><a href="{$archiveBase}/s/archive/item">Browse all archive records</a></p>
[ravenkey_omeka_search_form]
HTML,
    ],
    [
        'title' => 'Villages',
        'slug' => 'villages',
        'excerpt' => 'Directory of village pages across the Ravenkey portal.',
        'content' => <<<HTML
<p>Browse the village pages that make up Ravenkey and follow each community’s path into related archival materials.</p>
HTML,
    ],
    [
        'title' => 'Nulato',
        'slug' => 'nulato',
        'excerpt' => 'Portal page for Nulato history, collections, and archive materials.',
        'content' => <<<HTML
<p>Nulato is the first fully connected village page in Ravenkey, linking public interpretation with published archive records.</p>

[ravenkey_omeka_village_showcase village_key="nulato" community="Nulato" limit="4" heading="Nulato"]

[ravenkey_omeka_items village_key="nulato" record_type="Oral History" limit="3" heading="Oral Histories"]

[ravenkey_omeka_items village_key="nulato" record_type="Document" limit="3" heading="Documents"]

<p><a href="{$archiveBase}/s/archive/item">Search the archive</a></p>
HTML,
    ],
    [
        'title' => 'Unalakleet',
        'slug' => 'unalakleet',
        'excerpt' => 'Portal page for Unalakleet history, collections, and archive materials.',
        'content' => <<<HTML
<p>Unalakleet highlights language, education, and coastal community records published through the archive.</p>

[ravenkey_omeka_village_showcase village_key="unalakleet" community="Unalakleet" limit="4" heading="Unalakleet"]

[ravenkey_omeka_items village_key="unalakleet" record_type="Audio" limit="3" heading="Language and Audio"]

[ravenkey_omeka_items village_key="unalakleet" record_type="Newsletter" limit="3" heading="Newsletters and School Records"]

<p><a href="{$archiveBase}/s/archive/item">Search the archive</a></p>
HTML,
    ],
    [
        'title' => 'Oral Histories',
        'slug' => 'oral-histories',
        'excerpt' => 'Oral history pathways into the Ravenkey archive.',
        'content' => <<<HTML
<p>Explore interviews, storytelling, and community memory that have been published through the Ravenkey archive.</p>
[ravenkey_omeka_items search="Interview" limit="6" heading="Interview and Oral History Highlights"]
[ravenkey_omeka_search_form placeholder="Search oral histories" button="Search the archive"]
HTML,
    ],
    [
        'title' => 'Photographs',
        'slug' => 'photographs',
        'excerpt' => 'Photograph collections and visual history across the portal.',
        'content' => <<<HTML
<p>Photographs connect families, places, gatherings, and local history across the Ravenkey platform.</p>
[ravenkey_omeka_items search="Photograph" limit="6" heading="Photograph Highlights"]
[ravenkey_omeka_items limit="6" heading="Recent Visual Materials"]
HTML,
    ],
    [
        'title' => 'Language',
        'slug' => 'language',
        'excerpt' => 'Language materials, place names, and recordings tied to village knowledge.',
        'content' => <<<HTML
<p>Language pathways connect words, place names, pronunciations, and recordings to community history and continuity.</p>
[ravenkey_omeka_items search="Language" limit="6" heading="Language-Related Records"]
[ravenkey_omeka_items search="Place" limit="6" heading="Place Names and Location Records"]
HTML,
    ],
    [
        'title' => 'Documents',
        'slug' => 'documents',
        'excerpt' => 'Newsletters, notes, reports, and document-based archive materials.',
        'content' => <<<HTML
<p>Documents include newsletters, notes, indexes, and records that connect community memory to published collections and archival context.</p>
[ravenkey_omeka_items search="Newsletter" limit="6" heading="Featured Documents"]
[ravenkey_omeka_items limit="6" heading="Recent Records"]
HTML,
    ],
    [
        'title' => 'Contact',
        'slug' => 'contact',
        'excerpt' => 'How to collaborate with Ravenkey on village history and archival stewardship.',
        'content' => <<<HTML
<p>Ravenkey welcomes collaboration from tribal organizations, elders, families, archivists, funders, and partner institutions.</p>
<ul>
  <li>Discuss village partnerships and public history planning.</li>
  <li>Share collections, oral histories, and archival priorities.</li>
  <li>Coordinate grants, funding conversations, and partner outreach.</li>
  <li>Review metadata, permissions, and community stewardship workflows.</li>
</ul>
<p>Email <a href="mailto:info@ravenkey.org">info@ravenkey.org</a> to start a conversation.</p>
HTML,
    ],
    [
        'title' => 'Privacy Notice',
        'slug' => 'privacy',
        'excerpt' => 'Privacy notice for the Ravenkey public portal.',
        'content' => <<<HTML
<p>Ravenkey respects the privacy of visitors, contributors, and partner communities using this public portal.</p>
<h2>Information Ravenkey may receive</h2>
<p>Ravenkey may receive information you voluntarily share through email, contact forms, or partnership inquiries. Basic technical information such as browser type, referring page, and general traffic statistics may also be collected through standard website hosting and analytics tools.</p>
<h2>How information is used</h2>
<p>Information is used to respond to inquiries, improve the portal, maintain site security, and support archival stewardship and community collaboration. Ravenkey does not sell personal information.</p>
<h2>Archival and cultural sensitivity</h2>
<p>Some public records may reference communities, families, or cultural materials that carry additional stewardship expectations. Privacy, permissions, and cultural-use review may differ across collections and communities.</p>
<h2>Contact</h2>
<p>Questions about privacy can be directed to <a href="mailto:info@ravenkey.org">info@ravenkey.org</a>.</p>
HTML,
    ],
    [
        'title' => 'Terms of Use',
        'slug' => 'terms',
        'excerpt' => 'Terms of use for the Ravenkey public portal.',
        'content' => <<<HTML
<p>Ravenkey provides public access to village history, descriptive information, and approved archival materials for educational, cultural, and research use.</p>
<h2>Use of site content</h2>
<p>Visitors may browse, read, and share links to public portal pages. Reuse of images, documents, audio, or other archival materials may be subject to separate rights statements, community expectations, or collection-specific restrictions.</p>
<h2>No warranty</h2>
<p>Ravenkey works to provide accurate and respectful public information, but content may change as records are reviewed, corrected, or expanded over time.</p>
<h2>Respectful use</h2>
<p>Users should not misuse the site, attempt unauthorized access, or ignore rights and cultural-use guidance attached to records and collections.</p>
<h2>Questions</h2>
<p>Questions about use of content or permissions can be sent to <a href="mailto:info@ravenkey.org">info@ravenkey.org</a>.</p>
HTML,
    ],
    [
        'title' => 'Accessibility',
        'slug' => 'accessibility',
        'excerpt' => 'Accessibility statement for the Ravenkey public portal.',
        'content' => <<<HTML
<p>Ravenkey aims to provide a public portal that is usable across devices and accessible to a broad range of visitors.</p>
<h2>Ongoing improvements</h2>
<p>Accessibility work is ongoing and includes attention to readable typography, responsive layouts, keyboard access, alt text, and clearer navigation patterns as the platform grows.</p>
<h2>Known limits</h2>
<p>Some archival records, scanned documents, legacy media, or externally sourced materials may have accessibility limitations that Ravenkey will continue working to improve over time.</p>
<h2>Feedback</h2>
<p>If you encounter an accessibility issue, please contact <a href="mailto:info@ravenkey.org">info@ravenkey.org</a> with the page URL and a short description of the problem.</p>
HTML,
    ],
    [
        'title' => 'Funding & Partnerships',
        'slug' => 'funding-partnerships',
        'excerpt' => 'Information for foundations, grantmakers, and institutional partners interested in Ravenkey.',
        'content' => <<<HTML
<p>Ravenkey is designed as a nonprofit-minded, community-centered public history and archival access platform that can support phased village onboarding, responsible stewardship, and durable long-term infrastructure.</p>
<h2>What support helps make possible</h2>
<ul>
  <li>Village-centered public history pages that connect narrative context to archival discovery.</li>
  <li>Metadata, permissions, and review workflows that help communities steward materials responsibly.</li>
  <li>Technical infrastructure for scalable growth across multiple villages and collections.</li>
  <li>Improved access to oral histories, photographs, language materials, newsletters, and community records.</li>
</ul>
<h2>Who Ravenkey can work with</h2>
<p>Ravenkey is prepared to collaborate with foundations, tribal organizations, archives, libraries, museums, researchers, and public-sector partners who share an interest in long-term cultural stewardship and community visibility.</p>
<h2>Priority conversations</h2>
<ul>
  <li>Planning support for village onboarding and collection preparation.</li>
  <li>Funding partnerships for platform development, stewardship workflows, and public access tools.</li>
  <li>Technical collaboration around metadata standards, rights review, and archival publishing.</li>
  <li>Institutional coordination for public history, preservation, and access initiatives.</li>
</ul>
<p>To discuss funding, partnership, or grant alignment, email <a href="mailto:info@ravenkey.org">info@ravenkey.org</a>.</p>
HTML,
    ],
];

$pageIds = [];
foreach ($pages as $page) {
    $pageIds[$page['slug']] = upsert_page($page);
}

$villages = [
    [
        'title' => 'Shageluk',
        'slug' => 'shageluk',
        'status' => 'Planning',
        'region' => 'Interior Alaska',
        'excerpt' => 'A future village portal page for community history, language materials, and local records.',
        'omeka_url' => $archiveBase . '/s/archive/item',
        'portal_url' => home_url('/villages/shageluk/'),
        'content' => <<<HTML
<p>Shageluk is represented here as a planning-stage village page that can grow into a full public history and archive pathway.</p>
<p>This sample entry shows how additional communities can be added to Ravenkey over time.</p>
HTML,
    ],
    [
        'title' => 'Unalakleet',
        'slug' => 'unalakleet',
        'status' => 'Live',
        'region' => 'Norton Sound',
        'excerpt' => 'Village page connecting Unalakleet public interpretation to published archive collections.',
        'omeka_url' => archive_search_url('Unalakleet'),
        'portal_url' => home_url('/unalakleet/'),
        'content' => <<<HTML
<p>Unalakleet’s village page connects local interpretation with language resources, education records, and community collections available in the archive.</p>
<p>Use this page to introduce the village, highlight priority topics, and guide visitors into the archive.</p>
HTML,
    ],
    [
        'title' => 'Nulato',
        'slug' => 'nulato',
        'status' => 'Live / Initial Focus',
        'region' => 'Yukon River',
        'excerpt' => 'The first featured village in the Ravenkey portal, linking storytelling and archive collection records.',
        'omeka_url' => archive_search_url('Nulato'),
        'portal_url' => home_url('/nulato/'),
        'content' => <<<HTML
<p>Nulato is the lead community example for Ravenkey, bringing together oral histories, photographs, place knowledge, and archival discovery in one public-facing page.</p>
<p>This village page is designed to guide visitors from story and context into related archival materials.</p>
HTML,
    ],
];

$villageIds = [];
foreach ($villages as $village) {
    $villageIds[$village['slug']] = upsert_village($village);
}

$menuName = 'Primary Menu';
$menu = wp_get_nav_menu_object($menuName);
$menuId = $menu ? (int) $menu->term_id : wp_create_nav_menu($menuName);

$menuItems = [
    ['title' => 'About', 'object_id' => $pageIds['about']],
    ['title' => 'Villages', 'object_id' => $pageIds['villages']],
    ['title' => 'Archive', 'object_id' => $pageIds['archive']],
    ['title' => 'Oral Histories', 'object_id' => $pageIds['oral-histories']],
    ['title' => 'Photographs', 'object_id' => $pageIds['photographs']],
    ['title' => 'Contact', 'object_id' => $pageIds['contact']],
];

$existingMenuItems = wp_get_nav_menu_items($menuId) ?: [];
foreach ($existingMenuItems as $item) {
    wp_delete_post((int) $item->ID, true);
}

$position = 1;
foreach ($menuItems as $item) {
    wp_update_nav_menu_item($menuId, 0, [
        'menu-item-title' => $item['title'],
        'menu-item-object' => 'page',
        'menu-item-object-id' => $item['object_id'],
        'menu-item-type' => 'post_type',
        'menu-item-status' => 'publish',
        'menu-item-position' => $position++,
    ]);
}

$locations = get_theme_mod('nav_menu_locations', []);
$locations['primary'] = $menuId;
set_theme_mod('nav_menu_locations', $locations);

flush_rewrite_rules();

echo json_encode([
    'theme' => wp_get_theme()->get('Name'),
    'menu_id' => $menuId,
    'pages' => $pageIds,
    'villages' => $villageIds,
    'bridge_options' => get_option('ravenkey_archive_bridge_options'),
], JSON_PRETTY_PRINT) . PHP_EOL;
