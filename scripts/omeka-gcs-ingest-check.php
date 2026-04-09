#!/usr/bin/env php
<?php

declare(strict_types=1);

use Omeka\Entity\Media;
use Omeka\Entity\User;

require '/var/www/html/bootstrap.php';

function fail(string $message): void
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

function literalValue(int $propertyId, string $text): array
{
    return [
        'type' => 'literal',
        'property_id' => $propertyId,
        '@value' => $text,
    ];
}

function lookupPropertyId(Omeka\Api\Manager $api, string $term): int
{
    $response = $api->search('properties', ['term' => $term]);
    $content = $response->getContent();
    if (!$content) {
        fail("Unable to resolve Omeka property term: {$term}");
    }
    return (int) $content[0]->id();
}

$options = getopt('', ['ingest-url:']);
$ingestUrl = $options['ingest-url'] ?? 'http://127.0.0.1/application/asset/thumbnails/audio.png';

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
    fail('No active global_admin user found in Omeka');
}
$auth->getStorage()->write($adminUser);

$titlePropertyId = lookupPropertyId($api, 'dcterms:title');
$timestamp = gmdate('Y-m-d\TH:i:s\Z');

$itemPayload = [
    'o:is_public' => false,
    'dcterms:title' => [literalValue($titlePropertyId, "GCS Validation Item {$timestamp}")],
];
$item = $api->create('items', $itemPayload)->getContent();

$sourceName = basename(parse_url($ingestUrl, PHP_URL_PATH) ?: 'ingested-file');

$mediaPayload = [
    'o:item' => ['o:id' => $item->id()],
    'o:ingester' => 'url',
    'ingest_url' => $ingestUrl,
    'dcterms:title' => [literalValue($titlePropertyId, "GCS Validation Media {$timestamp}")],
];
$mediaRepresentation = $api->create('media', $mediaPayload)->getContent();
$mediaId = (int) $mediaRepresentation->id();

/** @var Media|null $media */
$media = $entityManager->find(Media::class, $mediaId);
if (!$media) {
    fail('Unable to reload created media entity');
}

$storageId = (string) $media->getStorageId();
$extension = $media->getExtension();
$originalPath = $extension ? "original/{$storageId}.{$extension}" : "original/{$storageId}";
$thumbnailPaths = [
    "large/{$storageId}.jpg",
    "medium/{$storageId}.jpg",
    "square/{$storageId}.jpg",
];
$finalizedOriginalFsPath = "/var/www/html/files/{$originalPath}";
$recomputedSha256 = is_readable($finalizedOriginalFsPath)
    ? hash_file('sha256', $finalizedOriginalFsPath)
    : null;

$result = [
    'item_id' => (int) $item->id(),
    'media_id' => $mediaId,
    'source_file' => $sourceName,
    'ingest_url' => $ingestUrl,
    'storage_id' => $storageId,
    'extension' => $extension,
    'has_original' => (bool) $media->hasOriginal(),
    'has_thumbnails' => (bool) $media->hasThumbnails(),
    'original_path' => $originalPath,
    'thumbnail_paths' => $thumbnailPaths,
    'filesystem_checks' => [
        'original_exists' => is_file("/var/www/html/files/{$originalPath}"),
        'large_exists' => is_file("/var/www/html/files/{$thumbnailPaths[0]}"),
        'medium_exists' => is_file("/var/www/html/files/{$thumbnailPaths[1]}"),
        'square_exists' => is_file("/var/www/html/files/{$thumbnailPaths[2]}"),
    ],
    'core_sha256' => $media->getSha256(),
    'stored_metadata' => [
        'sha256' => is_array($media->getData()) ? ($media->getData()['sha256'] ?? null) : null,
        'normalized_filename' => is_array($media->getData()) ? ($media->getData()['normalized_filename'] ?? null) : null,
        'original_filename' => is_array($media->getData()) ? ($media->getData()['original_filename'] ?? null) : null,
        'media_category' => is_array($media->getData()) ? ($media->getData()['media_category'] ?? null) : null,
    ],
    'recomputed_sha256' => $recomputedSha256,
];

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
