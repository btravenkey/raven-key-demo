#!/usr/bin/env php
<?php

declare(strict_types=1);

use Omeka\Entity\Media;
use Omeka\Entity\User;

require '/var/www/html/bootstrap.php';

function failMulti(string $message): void
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

function literalValueMulti(int $propertyId, string $text): array
{
    return [
        'type' => 'literal',
        'property_id' => $propertyId,
        '@value' => $text,
    ];
}

function propertyIdByTerm(Omeka\Api\Manager $api, string $term): int
{
    $response = $api->search('properties', ['term' => $term]);
    $content = $response->getContent();
    if (!$content) {
        failMulti("Unable to resolve Omeka property term: {$term}");
    }
    return (int) $content[0]->id();
}

$options = getopt('', ['url-audio:', 'url-photo:']);
$audioUrl = $options['url-audio'] ?? 'https://samplelib.com/mp3/sample-3s.mp3';
$photoUrl = $options['url-photo'] ?? 'https://picsum.photos/seed/ravenkey-multi/300/200.jpg';
$urls = [$audioUrl, $photoUrl];

$application = Omeka\Mvc\Application::init(require OMEKA_PATH . '/application/config/application.config.php');
$services = $application->getServiceManager();
$entityManager = $services->get('Omeka\EntityManager');
$auth = $services->get('Omeka\AuthenticationService');
$api = $services->get('Omeka\ApiManager');

$adminUser = $entityManager->getRepository(User::class)->findOneBy([
    'role' => 'global_admin',
    'isActive' => true,
], ['id' => 'ASC']);
if (!$adminUser) {
    failMulti('No active global_admin user found in Omeka');
}
$auth->getStorage()->write($adminUser);

$titlePropertyId = propertyIdByTerm($api, 'dcterms:title');
$timestamp = gmdate('Y-m-d\TH:i:s\Z');

$itemPayload = [
    'o:is_public' => false,
    'dcterms:title' => [literalValueMulti($titlePropertyId, "Multi-file Validation Item {$timestamp}")],
];
$item = $api->create('items', $itemPayload)->getContent();

$result = [
    'item_id' => (int) $item->id(),
    'media' => [],
];

foreach ($urls as $url) {
    $mediaPayload = [
        'o:item' => ['o:id' => $item->id()],
        'o:ingester' => 'url',
        'ingest_url' => $url,
        'dcterms:title' => [literalValueMulti($titlePropertyId, "Multi-file Validation Media {$timestamp}")],
    ];
    $mediaRepresentation = $api->create('media', $mediaPayload)->getContent();
    $mediaId = (int) $mediaRepresentation->id();

    /** @var Media|null $media */
    $media = $entityManager->find(Media::class, $mediaId);
    if (!$media) {
        failMulti("Unable to reload created media entity {$mediaId}");
    }

    $mediaData = is_array($media->getData()) ? $media->getData() : [];
    $result['media'][] = [
        'media_id' => $mediaId,
        'source_file' => basename(parse_url($url, PHP_URL_PATH) ?: 'ingested-file'),
        'ingest_url' => $url,
        'storage_id' => (string) $media->getStorageId(),
        'extension' => $media->getExtension(),
        'core_sha256' => $media->getSha256(),
        'stored_metadata' => [
            'sha256' => $mediaData['sha256'] ?? null,
            'normalized_filename' => $mediaData['normalized_filename'] ?? null,
            'original_filename' => $mediaData['original_filename'] ?? null,
            'media_category' => $mediaData['media_category'] ?? null,
        ],
    ];
}

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
