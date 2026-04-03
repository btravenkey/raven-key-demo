#!/usr/bin/env php
<?php

declare(strict_types=1);

require '/var/www/html/wp-load.php';
require_once '/var/www/html/wp-admin/includes/plugin.php';

$options = getopt('', [
    'site-url:',
    'api-base-url:',
    'key-identity:',
    'key-credential:',
    'publish-key-identity::',
    'publish-key-credential::',
]);
foreach (['site-url', 'api-base-url', 'key-identity', 'key-credential'] as $required) {
    if (!isset($options[$required]) || $options[$required] === '') {
        fwrite(STDERR, "Missing required option --{$required}\n");
        exit(1);
    }
}

update_option('siteurl', $options['site-url']);
update_option('home', $options['site-url']);

activate_plugin('ravenkey-archive-bridge/ravenkey-archive-bridge.php');

update_option('ravenkey_archive_bridge_options', [
    'api_base_url' => $options['api-base-url'],
    'site_slug' => 'archive',
    'community_property_term' => 'dcterms:spatial',
    'village_key_property_term' => 'dcterms:identifier',
    'record_type_property_term' => 'dcterms:type',
    'search_path' => '/s/archive/item',
    'cache_ttl' => 300,
    'api_key_identity' => $options['key-identity'],
    'api_key_credential' => $options['key-credential'],
    'publish_api_key_identity' => $options['publish-key-identity'] ?? '',
    'publish_api_key_credential' => $options['publish-key-credential'] ?? '',
]);

$pages = [
    [
        'title' => 'Archive',
        'slug' => 'archive',
        'content' => '[ravenkey_omeka_item_sets limit="6" heading="Community Collections"]' . "\n\n"
            . '[ravenkey_omeka_items limit="6" heading="Recent Archive Items"]',
    ],
    [
        'title' => 'Nulato',
        'slug' => 'nulato',
        'content' => '[ravenkey_omeka_village_showcase village_key="nulato" community="Nulato" limit="4" heading="Nulato"]' . "\n\n"
            . '[ravenkey_omeka_items village_key="nulato" record_type="Oral History" limit="3" heading="Oral Histories"]' . "\n\n"
            . '[ravenkey_omeka_items village_key="nulato" record_type="Document" limit="3" heading="Documents"]',
    ],
    [
        'title' => 'Unalakleet',
        'slug' => 'unalakleet',
        'content' => '[ravenkey_omeka_village_showcase village_key="unalakleet" community="Unalakleet" limit="4" heading="Unalakleet"]' . "\n\n"
            . '[ravenkey_omeka_items village_key="unalakleet" record_type="Audio" limit="3" heading="Language and Audio"]' . "\n\n"
            . '[ravenkey_omeka_items village_key="unalakleet" record_type="Newsletter" limit="3" heading="Newsletters and School Records"]',
    ],
    [
        'title' => 'Privacy Notice',
        'slug' => 'privacy',
        'content' => '<p>Ravenkey respects the privacy of visitors, contributors, and partner communities using this public portal.</p>',
    ],
    [
        'title' => 'Terms of Use',
        'slug' => 'terms',
        'content' => '<p>Ravenkey provides public access to village history, descriptive information, and approved archival materials for educational, cultural, and research use.</p>',
    ],
    [
        'title' => 'Accessibility',
        'slug' => 'accessibility',
        'content' => '<p>Ravenkey aims to provide a public portal that is usable across devices and accessible to a broad range of visitors.</p>',
    ],
    [
        'title' => 'Funding & Partnerships',
        'slug' => 'funding-partnerships',
        'content' => '<p>Ravenkey is designed as a community-centered public history and archival access platform for sustainable village-by-village growth.</p>',
    ],
];

foreach ($pages as $page) {
    $existing = get_page_by_path($page['slug'], OBJECT, 'page');
    $postarr = [
        'post_title' => $page['title'],
        'post_name' => $page['slug'],
        'post_content' => $page['content'],
        'post_status' => 'publish',
        'post_type' => 'page',
    ];

    if ($existing) {
        $postarr['ID'] = $existing->ID;
        wp_update_post($postarr);
        echo "updated {$page['slug']}\n";
    } else {
        $id = wp_insert_post($postarr);
        echo "created {$page['slug']}:{$id}\n";
    }
}

echo json_encode([
    'siteurl' => get_option('siteurl'),
    'home' => get_option('home'),
    'active_plugins' => get_option('active_plugins'),
    'bridge_options' => get_option('ravenkey_archive_bridge_options'),
], JSON_PRETTY_PRINT) . PHP_EOL;
