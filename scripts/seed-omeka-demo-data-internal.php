#!/usr/bin/env php
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
<?php

declare(strict_types=1);

use Omeka\Entity\User;

require '/var/www/html/bootstrap.php';

function parse_args(array $argv): array
{
    $options = getopt('', ['fixture:', 'user-id:', 'base-url:']);
    foreach (['fixture', 'user-id', 'base-url'] as $required) {
        if (!isset($options[$required]) || $options[$required] === '') {
            fwrite(STDERR, "Missing required option --{$required}\n");
            exit(1);
        }
    }
    return $options;
}

function literal_value(int $propertyId, string $text): array
{
    return [
        'type' => 'literal',
        'property_id' => $propertyId,
        '@value' => $text,
    ];
}

function lookup_property_id(Omeka\Api\Manager $api, string $term): int
{
    $response = $api->search('properties', ['term' => $term]);
    $content = $response->getContent();
    if (!$content) {
        throw new RuntimeException("Unable to find property term {$term}");
    }
    return $content[0]->id();
}

function configure_server_context($services, string $baseUrl): void
{
    $parts = parse_url($baseUrl);
    $path = $parts['path'] ?? '';

    $viewHelperManager = $services->get('ViewHelperManager');
    $viewHelperManager->get('BasePath')->setBasePath($path);
    $services->get('Router')->setBaseUrl($path);

    $scheme = $parts['scheme'] ?? 'http';
    $host = $parts['host'] ?? 'localhost';
    $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

    $serverUrlHelper = $viewHelperManager->get('ServerUrl');
    $serverUrlHelper->setScheme($scheme);
    $serverUrlHelper->setHost($host);
    $serverUrlHelper->setPort($port);
}

$options = parse_args($argv);
$fixture = json_decode(file_get_contents($options['fixture']), true, 512, JSON_THROW_ON_ERROR);

$application = Omeka\Mvc\Application::init(require OMEKA_PATH . '/application/config/application.config.php');
$services = $application->getServiceManager();
$entityManager = $services->get('Omeka\EntityManager');
$auth = $services->get('Omeka\AuthenticationService');
$api = $services->get('Omeka\ApiManager');

configure_server_context($services, $options['base-url']);

$user = $entityManager->find(User::class, (int) $options['user-id']);
if (!$user) {
    throw new RuntimeException('Unable to find requested Omeka user');
}
$auth->getStorage()->write($user);

$propertyIds = [
    'title' => lookup_property_id($api, 'dcterms:title'),
    'description' => lookup_property_id($api, 'dcterms:description'),
    'spatial' => lookup_property_id($api, 'dcterms:spatial'),
    'subject' => lookup_property_id($api, 'dcterms:subject'),
    'creator' => lookup_property_id($api, 'dcterms:creator'),
];

foreach ($fixture['villages'] as $village) {
    $itemSetPayload = [
        'o:is_public' => true,
        'dcterms:title' => [literal_value($propertyIds['title'], $village['name'] . ' Digital Archive')],
        'dcterms:description' => [literal_value($propertyIds['description'], $village['description'])],
        'dcterms:spatial' => [literal_value($propertyIds['spatial'], $village['name'])],
        'dcterms:subject' => [literal_value($propertyIds['subject'], $village['region'])],
    ];

    $itemSet = $api->create('item_sets', $itemSetPayload)->getContent();
    printf("Created item set %d: %s\n", $itemSet->id(), $itemSet->displayTitle());

    foreach ($village['items'] as $item) {
        $itemPayload = [
            'o:is_public' => true,
            'o:item_set' => [['o:id' => $itemSet->id()]],
            'dcterms:title' => [literal_value($propertyIds['title'], $item['title'])],
            'dcterms:description' => [literal_value($propertyIds['description'], $item['description'])],
            'dcterms:spatial' => [literal_value($propertyIds['spatial'], $village['name'])],
            'dcterms:subject' => [literal_value($propertyIds['subject'], $item['subject'])],
        ];

        if (!empty($item['creator'])) {
            $itemPayload['dcterms:creator'] = [literal_value($propertyIds['creator'], $item['creator'])];
        }

        $created = $api->create('items', $itemPayload)->getContent();
        printf("  Created item %d: %s\n", $created->id(), $created->displayTitle());
    }
}
