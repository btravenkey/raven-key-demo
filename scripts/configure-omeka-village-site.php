#!/usr/bin/env php
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
<?php

declare(strict_types=1);

configure_cli_database_ini();

use Omeka\Entity\User;
use Omeka\Job\DispatchStrategy\Synchronous;

require '/var/www/html/bootstrap.php';

$options = getopt('', ['user-id:', 'slug:', 'title:', 'theme:', 'community:']);
foreach (['user-id', 'slug', 'title', 'theme', 'community'] as $required) {
    if (!isset($options[$required]) || $options[$required] === '') {
        fwrite(STDERR, "Missing required option --{$required}\n");
        exit(1);
    }
}

$application = Omeka\Mvc\Application::init(require OMEKA_PATH . '/application/config/application.config.php');
$services = $application->getServiceManager();
$entityManager = $services->get('Omeka\EntityManager');
$auth = $services->get('Omeka\AuthenticationService');
$api = $services->get('Omeka\ApiManager');
$dispatcher = $services->get('Omeka\Job\Dispatcher');
$strategy = $services->get(Synchronous::class);

$user = $entityManager->find(User::class, (int) $options['user-id']);
if (!$user) {
    throw new RuntimeException('Unable to find requested Omeka user');
}
$auth->getStorage()->write($user);

$slug = $options['slug'];
$title = $options['title'];
$theme = $options['theme'];
$community = $options['community'];

$query = [
    'is_public' => 1,
    'property' => [
        [
            'joiner' => 'and',
            'property' => 'dcterms:spatial',
            'type' => 'eq',
            'text' => $community,
        ],
    ],
];

$existing = $api->search('sites', ['slug' => $slug])->getContent();
if ($existing) {
    $site = $existing[0];
    $api->update('sites', $site->id(), [
        'o:slug' => $slug,
        'o:title' => $title,
        'o:theme' => $theme,
        'o:item_pool' => $query,
        'o:assign_new_items' => true,
    ], [], ['isPartial' => true]);
    $siteId = $site->id();
    echo "Updated site {$siteId} with slug {$slug}\n";
} else {
    $site = $api->create('sites', [
        'o:slug' => $slug,
        'o:title' => $title,
        'o:theme' => $theme,
        'o:item_pool' => $query,
        'o:assign_new_items' => true,
    ])->getContent();
    $siteId = $site->id();
    echo "Created site {$siteId} with slug {$slug}\n";
}

$dispatcher->dispatch('Omeka\\Job\\UpdateSiteItems', [
    'sites' => [$siteId => $query],
    'action' => 'replace',
], $strategy);

echo json_encode([
    'site_id' => $siteId,
    'slug' => $slug,
    'title' => $title,
    'community' => $community,
], JSON_PRETTY_PRINT) . PHP_EOL;

function configure_cli_database_ini(): void
{
    $databaseIni = '/var/www/html/config/database.ini';
    if (!is_readable($databaseIni)) {
        return;
    }

    $contents = (string) file_get_contents($databaseIni);
    if (preg_match('/^user\s*=\s*"[^"]+"/m', $contents) && preg_match('/^host\s*=\s*"[^"]+"/m', $contents)) {
        return;
    }

    $host = getenv('DB_HOST') ?: '';
    $name = getenv('DB_NAME') ?: '';
    $user = getenv('DB_USER') ?: '';
    $password = getenv('DB_PASSWORD') ?: '';

    if ($host === '' || $name === '' || $user === '') {
        return;
    }

    [$hostname, $port] = array_pad(explode(':', $host, 2), 2, '');
    $databaseConfig = [
        'user' => $user,
        'password' => $password,
        'dbname' => $name,
        'host' => $hostname,
    ];

    if ($port !== '') {
        $databaseConfig['port'] = $port;
    }

    $payload = '';
    foreach ($databaseConfig as $key => $value) {
        $payload .= sprintf("%s = \"%s\"\n", $key, addcslashes($value, "\"\\"));
    }

    file_put_contents($databaseIni, $payload);
}
