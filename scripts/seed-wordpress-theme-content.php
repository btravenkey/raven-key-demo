#!/usr/bin/env php
<?php

declare(strict_types=1);

require '/var/www/html/wp-load.php';
require_once '/var/www/html/wp-admin/includes/plugin.php';
require_once '/var/www/html/wp-admin/includes/nav-menu.php';

$archiveBase = getenv('OMEKA_PUBLIC_URL') ?: getenv('OMEKA_URL') ?: 'https://archive.ravenkey.org';
$archiveBase = rtrim($archiveBase, '/');
$archiveInternalBase = getenv('OMEKA_INTERNAL_URL') ?: $archiveBase;
$archiveInternalBase = rtrim($archiveInternalBase, '/');
$portalArchiveItems = rtrim((string) home_url('/archive-items/'), '/');
$portalThemeSlug = getenv('PORTAL_THEME_SLUG') ?: 'ravenkey-theme-portal-institutional';

activate_plugin('ravenkey-archive-bridge/ravenkey-archive-bridge.php');
switch_theme($portalThemeSlug);

$bridgeOptions = get_option('ravenkey_archive_bridge_options', []);
$bridgeOptions = wp_parse_args(
    is_array($bridgeOptions) ? $bridgeOptions : [],
    [
        'api_base_url' => $archiveBase,
        'api_internal_base_url' => $archiveInternalBase,
        'site_slug' => 'archive',
        'community_property_term' => 'dcterms:spatial',
        'search_path' => '/s/archive/item',
        'cache_ttl' => 300,
        'api_key_identity' => '',
        'api_key_credential' => '',
    ]
);
$bridgeOptions['api_base_url'] = $archiveBase;
$bridgeOptions['api_internal_base_url'] = $archiveInternalBase;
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
    global $portalArchiveItems;
    $base = $portalArchiveItems;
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
        'title' => 'About RavenKey LLC',
        'slug' => 'about',
        'excerpt' => 'Overview of RavenKey LLC for foundations, tribal partners, and public-sector grantmakers.',
        'content' => <<<HTML
<p>RavenKey LLC is building a village-centered digital history and archive platform that helps tribal communities present public history in their own voice while connecting approved archival materials through a structured archive layer.</p>
<h2>What RavenKey LLC is doing</h2>
<p>RavenKey LLC combines a public-facing portal with a structured archive so village pages, historical interpretation, photographs, oral histories, language materials, and records can live in one clear public experience.</p>
<ul>
  <li>Create distinct public pages for individual villages instead of flattening all content into one generic archive.</li>
  <li>Connect storytelling, context, and community interpretation to searchable archival records.</li>
  <li>Support phased growth so one village can launch well first, then additional communities can be added over time.</li>
  <li>Build a durable technical foundation for metadata, permissions review, and long-term stewardship.</li>
</ul>
<h2>Why this matters</h2>
<p>Many community records are hard to discover, scattered across systems, or presented without enough local context. RavenKey LLC is designed to reduce that gap by making village history easier to find, understand, and steward responsibly.</p>
<ul>
  <li>Families and community members need a clearer path to photographs, interviews, documents, and language materials.</li>
  <li>Tribal organizations need infrastructure that can grow without requiring a custom rebuild for each village.</li>
  <li>Funders and public partners need a model that ties cultural visibility, archival access, and practical sustainability together.</li>
</ul>
<h2>How the model works</h2>
<p>RavenKey LLC starts with a strong public portal experience and connects it to an archival backend built for structured collections.</p>
<ul>
  <li><strong>Public portal:</strong> public village pages, narrative context, featured pathways, and partner-facing communication.</li>
  <li><strong>Archive layer:</strong> item-level records, metadata, collections, search, and long-term archival organization.</li>
  <li><strong>Village-specific pathways:</strong> each community can have its own entry point, featured collections, and archive views.</li>
  <li><strong>Incremental rollout:</strong> RavenKey LLC can launch one community, refine process and governance, then onboard others.</li>
</ul>
<h2>Current demonstration</h2>
<p>The current demonstration begins with Nulato and related archive pathways to show how a village-centered model can work in practice. The structure is designed to expand to additional communities as partnerships, content, and review processes mature.</p>
<h2>Why foundations and federal grant partners may care</h2>
<p>RavenKey LLC is not just a website project. It is a reusable community-history infrastructure model that supports cultural preservation, public access, local storytelling, and institutionally credible archival practice.</p>
<ul>
  <li>Preservation: brings vulnerable cultural materials into a more durable stewardship framework.</li>
  <li>Access: gives communities and the public a clearer route into approved records and collections.</li>
  <li>Capacity building: creates a repeatable method for onboarding additional villages over time.</li>
  <li>Public value: strengthens education, cultural continuity, and place-based historical understanding.</li>
</ul>
<h2>What support enables</h2>
<p>Support from foundations, tribal partners, and federal programs can help RavenKey LLC expand village onboarding, strengthen archival workflows, improve metadata and permissions review, and sustain the long-term operations needed for a trusted public platform.</p>
<p>RavenKey LLC is intended to grow as a respectful, community-centered system for preserving and presenting village history in ways that are visible, usable, and sustainable.</p>
HTML,
    ],
    [
        'title' => 'Archive',
        'slug' => 'archive',
        'excerpt' => 'Gateway page connecting the RavenKey LLC portal to the public archive.',
        'content' => <<<HTML
<p>The archive gateway connects the public RavenKey LLC portal to the archive and gives visitors a clear path into searchable records and published collections.</p>
<p><a href="{$portalArchiveItems}/">Browse all archive records</a></p>
[ravenkey_omeka_search_form]
HTML,
    ],
    [
        'title' => 'Villages',
        'slug' => 'villages',
        'excerpt' => 'Directory of village pages across the RavenKey LLC portal.',
        'content' => <<<HTML
<p>Browse the village pages that make up RavenKey LLC and follow each community’s path into related archival materials.</p>
HTML,
    ],
    [
        'title' => 'Nulato',
        'slug' => 'nulato',
        'excerpt' => 'Portal page for Nulato history, collections, and archive materials.',
        'content' => <<<HTML
<p>Nulato is the first fully connected village page in RavenKey LLC, linking public interpretation with published archive records.</p>

[ravenkey_omeka_village_showcase village_key="nulato" community="Nulato" limit="4" heading="Nulato"]

[ravenkey_omeka_items village_key="nulato" record_type="Oral History" limit="3" heading="Oral Histories"]

[ravenkey_omeka_items village_key="nulato" record_type="Document" limit="3" heading="Documents"]

<p><a href="{$portalArchiveItems}/">Search the archive</a></p>
HTML,
    ],
    [
        'title' => 'Oral Histories',
        'slug' => 'oral-histories',
        'excerpt' => 'Oral history pathways into the RavenKey LLC archive.',
        'content' => <<<HTML
<p>Explore interviews, storytelling, and community memory that have been published through the RavenKey LLC archive.</p>
[ravenkey_omeka_items search="Interview" limit="6" heading="Interview and Oral History Highlights"]
[ravenkey_omeka_search_form placeholder="Search oral histories" button="Search the archive"]
HTML,
    ],
    [
        'title' => 'Photographs',
        'slug' => 'photographs',
        'excerpt' => 'Photograph collections and visual history across the portal.',
        'content' => <<<HTML
<p>Photographs connect families, places, gatherings, and local history across the RavenKey LLC platform.</p>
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
        'excerpt' => 'How to collaborate with RavenKey LLC on village history and archival stewardship.',
        'content' => <<<HTML
<p>RavenKey LLC welcomes collaboration from tribal organizations, elders, families, archivists, funders, and partner institutions.</p>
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
        'excerpt' => 'Privacy policy and data protection for the RavenKey LLC public portal.',
        'content' => <<<HTML
<p>At RavenKey LLC, we are committed to protecting the privacy and dignity of our visitors, contributors, and the communities we serve. This Privacy Notice explains how we collect, use, and safeguard information on the RavenKey LLC public portal.</p>

<h2>Information We Collect</h2>
<p>RavenKey LLC collects minimal personal information. We may receive information you voluntarily share through email, contact forms, or partnership inquiries. Additionally, our hosting provider and standard analytics tools may collect basic technical information, such as your IP address, browser type, referring pages, and general traffic patterns, to help us maintain site security and improve user experience.</p>

<h2>How We Use Information</h2>
<p>Information collected is used solely to respond to your inquiries, improve the portal’s functionality, and support our mission of archival stewardship and community collaboration. RavenKey LLC does not sell, rent, or trade your personal information to third parties.</p>

<h2>Archival and Cultural Sensitivity</h2>
<p>RavenKey LLC hosts archival records that may include names, voices, and images of individuals from partner communities. We treat these materials with the utmost respect. If you have concerns about specific content related to your family or community, please contact us. Privacy and access considerations for archival collections are governed by community-specific agreements and cultural-use guidelines.</p>

<h2>Data Security</h2>
<p>We implement reasonable technical and organizational measures to protect the information we hold from unauthorized access, loss, or misuse. However, no digital platform is entirely secure, and we cannot guarantee absolute data protection.</p>

<h2>Contact Us</h2>
<p>If you have questions about this Privacy Notice or our data practices, please contact us at <a href="mailto:info@ravenkey.org">info@ravenkey.org</a>.</p>
HTML,
    ],
    [
        'title' => 'Terms of Use',
        'slug' => 'terms',
        'excerpt' => 'Legal terms and conditions for using the RavenKey LLC public portal and archival materials.',
        'content' => <<<HTML
<p>Welcome to RavenKey LLC. By accessing or using this public portal, you agree to comply with and be bound by the following Terms of Use. Please read them carefully.</p>

<h2>1. Acceptance of Terms</h2>
<p>Your use of RavenKey LLC constitutes your agreement to these Terms of Use and our Privacy Notice. If you do not agree, please do not use this site.</p>

<h2>2. Intellectual Property and Cultural Rights</h2>
<p>The content on this site, including text, logos, and portal design, is the property of RavenKey LLC or its partners. Archival materials—such as photographs, oral histories, and documents—may be subject to copyrights, trademarks, or traditional cultural expression rights held by individual contributors, families, or tribal organizations.</p>

<h2>3. Use of Archival Materials</h2>
<p>Archival materials are provided for educational, historical, and personal research purposes. Any other use, including commercial reproduction or publication, may require explicit permission from the relevant rights holders. Users are responsible for respecting all rights statements and cultural-use guidelines attached to specific records.</p>

<h2>4. Respectful Conduct</h2>
<p>Users agree to use RavenKey LLC in a respectful and lawful manner. Prohibited conduct includes attempting to gain unauthorized access to the site’s infrastructure, misrepresenting your identity, or using archival materials in a way that is disparaging or harmful to the source communities.</p>

<h2>5. Disclaimer of Warranties</h2>
<p>RavenKey LLC provides the portal "as is" and "as available." While we strive for accuracy and respect in our archival descriptions, we do not warrant that the content is complete, error-free, or up-to-date. Historical records may reflect the perspectives of their time and may contain information that is sensitive or difficult.</p>

<h2>6. Limitation of Liability</h2>
<p>RavenKey LLC, its directors, and its partners shall not be liable for any damages arising from your use of the site or your inability to access the site, to the fullest extent permitted by law.</p>

<h2>7. Modifications</h2>
<p>We reserve the right to modify these Terms of Use at any time. Changes will be effective immediately upon posting to the site.</p>

<h2>8. Contact Information</h2>
<p>For questions regarding these terms or permissions for content use, please email <a href="mailto:info@ravenkey.org">info@ravenkey.org</a>.</p>
HTML,
    ],
    [
        'title' => 'Accessibility',
        'slug' => 'accessibility',
        'excerpt' => 'RavenKey LLC’s commitment to providing an accessible digital experience for all users.',
        'content' => <<<HTML
<p>RavenKey LLC is dedicated to ensuring that our digital portal is accessible to the widest possible audience, regardless of ability or technology. We believe that community history and archival access should be available to everyone.</p>

<h2>Our Commitment</h2>
<p>We strive to conform to the Web Content Accessibility Guidelines (WCAG) 2.1, Level AA standards. Our goal is to provide a user-friendly experience that is perceivable, operable, understandable, and robust.</p>

<h2>Accessibility Features</h2>
<ul>
  <li><strong>Responsive Design:</strong> The portal is optimized for use on desktops, tablets, and smartphones.</li>
  <li><strong>Keyboard Navigation:</strong> We work to ensure that all interactive elements are accessible via keyboard.</li>
  <li><strong>Screen Reader Compatibility:</strong> We use semantic HTML and ARIA attributes to improve compatibility with assistive technologies.</li>
  <li><strong>Readable Typography:</strong> We prioritize high-contrast text and clear font choices for better readability.</li>
</ul>

<h2>Exceptions</h2>
<p>Due to the historical nature of our collections, some archival materials—such as legacy audio recordings, handwritten documents, or low-resolution historical photographs—may have inherent accessibility limitations. We are committed to providing alternative formats or descriptions where feasible upon request.</p>

<h2>Ongoing Efforts</h2>
<p>Accessibility is an ongoing journey. We regularly review our site to identify and fix potential barriers. As we onboard new villages and collections, we continue to refine our workflows to prioritize inclusive design.</p>

<h2>Feedback and Contact</h2>
<p>We welcome your feedback on the accessibility of RavenKey LLC. If you encounter any barriers or have suggestions for improvement, please contact us at <a href="mailto:info@ravenkey.org">info@ravenkey.org</a>. Please include the URL and a description of the issue you encountered.</p>
HTML,
    ],
    [
        'title' => 'Funding & Partnerships',
        'slug' => 'funding-partnerships',
        'excerpt' => 'Opportunities for foundations, tribal organizations, and institutional partners to support RavenKey LLC.',
        'content' => <<<HTML
<p>RavenKey LLC is a collaborative platform dedicated to village-centered cultural preservation and archival access. Our work is made possible through the support of foundations, tribal organizations, and public-sector partners who share our vision for durable and respectful community history infrastructure.</p>

<h2>Our Vision</h2>
<p>We believe that every community should have the tools to steward its own history. RavenKey LLC provides the bridge between public storytelling and professional archival practice, allowing communities to launch their own digital presence while maintaining institutional standards for long-term preservation.</p>

<h2>How to Support RavenKey LLC</h2>
<p>We are actively seeking partners to help us grow in several key areas:</p>
<ul>
  <li><strong>Village Onboarding:</strong> Funding to support the preparation of new community collections, metadata review, and landing page creation.</li>
  <li><strong>Archival Digitization:</strong> Support for the professional scanning and processing of vulnerable historical materials.</li>
  <li><strong>Technical Infrastructure:</strong> Investments in our scalable metadata and permissions systems to ensure the platform remains robust as it grows.</li>
  <li><strong>Public Education:</strong> Partnerships to create educational resources and guided pathways into the archive for schools and researchers.</li>
</ul>

<h2>Partnership Models</h2>
<p>RavenKey LLC works with a variety of stakeholders:</p>
<ul>
  <li><strong>Tribal Organizations:</strong> To develop community-owned digital archives and public history portals.</li>
  <li><strong>Foundations and Grantmakers:</strong> To align preservation goals with community visibility and public access.</li>
  <li><strong>Archives and Museums:</strong> To create clearer routes from institutional collections back to source communities.</li>
</ul>

<h2>Contact for Partnerships</h2>
<p>If you are interested in discussing funding opportunities, institutional collaboration, or how RavenKey LLC can support your community’s goals, please contact us at <a href="mailto:info@ravenkey.org">info@ravenkey.org</a>.</p>
HTML,
    ],
    [
        'title' => 'Cultural Use Policy',
        'slug' => 'cultural-use-policy',
        'excerpt' => 'Guidelines for the respectful access, use, and stewardship of community cultural materials on RavenKey LLC.',
        'content' => <<<HTML
<p>RavenKey LLC is a collaborative platform dedicated to the preservation and visibility of community history. Our Cultural Use Policy outlines the principles and guidelines that govern the respectful access and stewardship of cultural materials shared on this portal.</p>

<h2>1. Principle of Respectful Access</h2>
<p>Access to archival materials on RavenKey LLC is provided with the understanding that these records are a part of a community’s heritage. Users are expected to approach all content—including oral histories, photographs, and documents—with dignity and respect for the individuals and communities represented.</p>

<h2>2. Community Stewardship and Ownership</h2>
<p>RavenKey LLC recognizes that partner communities, families, and individual contributors maintain ongoing cultural and moral interests in the materials they share. While we provide the technical infrastructure for access, we respect the community’s role as the primary stewards of their own history.</p>

<h2>3. Cultural Sensitivity and Use</h2>
<p>Some materials on the portal may be subject to specific cultural use considerations. This may include:</p>
<ul>
  <li><strong>Restricted Use:</strong> Content that is intended for educational or community use only and should not be used for commercial purposes.</li>
  <li><strong>Family Knowledge:</strong> Materials that are deeply connected to specific families and should be cited and acknowledged appropriately.</li>
  <li><strong>Sensitive History:</strong> Historical records that reflect difficult or sensitive periods in community history and should be handled with care.</li>
</ul>

<h2>4. Prohibited Uses</h2>
<p>The following uses of archival materials from RavenKey LLC are strictly prohibited without prior written authorization from the relevant community or rights holder:</p>
<ul>
  <li>Commercial exploitation, sale, or licensing of archival images, audio, or documents.</li>
  <li>Alteration, manipulation, or misrepresentation of archival content in a way that distorts its original meaning or context.</li>
  <li>Use of materials in any manner that is derogatory, offensive, or harmful to the source community.</li>
</ul>

<h2>5. Attribution and Citation</h2>
<p>When referencing materials found on RavenKey LLC for research or educational purposes, users should provide clear attribution to the source village, the individual contributor (if known), and the RavenKey LLC platform. Proper citation honors the stewardship and labor involved in making these materials accessible.</p>

<h2>6. Concerns and Inquiries</h2>
<p>We work closely with our partners to ensure all content is shared appropriately. If you have concerns about the public visibility of specific cultural materials, or if you have questions about how a particular item may be used, please contact us at <a href="mailto:info@ravenkey.org">info@ravenkey.org</a>.</p>
HTML,
    ],
];

$pageIds = [];
foreach ($pages as $page) {
    $pageIds[$page['slug']] = upsert_page($page);
}

$villages = [
    [
        'title' => 'Nulato',
        'slug' => 'nulato',
        'status' => 'Live / Initial Focus',
        'region' => 'Yukon River',
        'excerpt' => 'The first featured village in the RavenKey LLC portal, linking storytelling and archive collection records.',
        'omeka_url' => archive_search_url('Nulato'),
        'portal_url' => home_url('/nulato/'),
        'content' => <<<HTML
<p>Nulato is the lead community example for RavenKey LLC, bringing together oral histories, photographs, place knowledge, and archival discovery in one public-facing page.</p>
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
