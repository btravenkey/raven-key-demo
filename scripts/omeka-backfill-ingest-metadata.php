#!/usr/bin/env php
<?php

declare(strict_types=1);

use Omeka\Entity\Media;
use Omeka\Entity\User;

require '/var/www/html/bootstrap.php';

function failBackfill(string $message): void
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

function parseBackfillIds(?string $idsOption): array
{
    if ($idsOption === null || trim($idsOption) === '') {
        return [];
    }
    $ids = [];
    foreach (explode(',', $idsOption) as $piece) {
        $id = (int) trim($piece);
        if ($id > 0) {
            $ids[] = $id;
        }
    }
    return array_values(array_unique($ids));
}

function parseBackfillData($raw): array
{
    if (is_array($raw)) {
        return $raw;
    }
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function parseNormalizedToken(string $value): ?array
{
    if (!preg_match('/^nul-([a-z0-9-]+)-([0-9]{8})-([0-9]{3})$/', $value, $matches)) {
        return null;
    }
    return [
        'category' => $matches[1],
        'date' => $matches[2],
        'sequence' => (int) $matches[3],
    ];
}

function inferCategoryFromText(string $text): ?string
{
    $normalized = strtolower($text);
    if ($normalized === '') {
        return null;
    }
    if (str_contains($normalized, 'audio') || str_contains($normalized, 'oral history')) {
        return 'audio';
    }
    if (str_contains($normalized, 'photo') || str_contains($normalized, 'image') || str_contains($normalized, 'jpeg') || str_contains($normalized, 'png')) {
        return 'photo';
    }
    if (str_contains($normalized, 'language')) {
        return 'language-text';
    }
    if (str_contains($normalized, 'video')) {
        return 'video';
    }
    if (str_contains($normalized, 'transcript')) {
        return 'transcript';
    }
    if (str_contains($normalized, 'document') || str_contains($normalized, 'pdf') || str_contains($normalized, 'text')) {
        return 'document';
    }
    return null;
}

function inferCategoryFromMime(?string $mime): string
{
    $mime = strtolower(trim((string) $mime));
    if (str_starts_with($mime, 'audio/')) {
        return 'audio';
    }
    if (str_starts_with($mime, 'image/')) {
        return 'photo';
    }
    if (str_starts_with($mime, 'video/')) {
        return 'video';
    }
    if ($mime === 'text/plain') {
        return 'language-text';
    }
    if (str_contains($mime, 'pdf') || str_starts_with($mime, 'text/')) {
        return 'document';
    }
    return 'document';
}

function inferCategory(Media $media, array $data): string
{
    $explicit = strtolower(trim((string) ($data['media_category'] ?? '')));
    if ($explicit !== '') {
        return $explicit;
    }

    $candidates = [
        (string) $media->getMediaType(),
        (string) $media->getSource(),
    ];

    foreach ($candidates as $candidate) {
        $fromText = inferCategoryFromText($candidate);
        if ($fromText !== null) {
            return $fromText;
        }
    }

    return inferCategoryFromMime($media->getMediaType());
}

function mediaDateToken(Media $media): string
{
    $created = $media->getCreated();
    if ($created instanceof DateTimeInterface) {
        $asImmutable = DateTimeImmutable::createFromInterface($created)->setTimezone(new DateTimeZone('UTC'));
        return $asImmutable->format('Ymd');
    }
    return gmdate('Ymd');
}

function extractFilenameFromSource(string $source): string
{
    $source = trim($source);
    if ($source === '') {
        return '';
    }
    $path = parse_url($source, PHP_URL_PATH);
    if (is_string($path) && trim($path) !== '') {
        return basename($path);
    }
    return basename($source);
}

function determineOriginalFilename(Media $media, array $data): string
{
    $existing = trim((string) ($data['original_filename'] ?? ''));
    if ($existing !== '') {
        return $existing;
    }
    $fromSource = extractFilenameFromSource((string) $media->getSource());
    if ($fromSource !== '') {
        return $fromSource;
    }
    $filename = trim((string) $media->getFilename());
    if ($filename !== '') {
        return $filename;
    }
    return 'media-' . (int) $media->getId();
}

function buildOriginalRelativePath(Media $media): string
{
    $filename = (string) $media->getFilename();
    if ($filename !== '') {
        return 'original/' . $filename;
    }
    $storageId = (string) $media->getStorageId();
    $extension = (string) $media->getExtension();
    if ($extension !== '') {
        return 'original/' . $storageId . '.' . $extension;
    }
    return 'original/' . $storageId;
}

function computeChecksumIfReadable(Media $media, string $basePath): ?string
{
    $relative = buildOriginalRelativePath($media);
    $path = rtrim($basePath, '/') . '/' . ltrim($relative, '/');
    if (!is_readable($path)) {
        return null;
    }
    $hash = hash_file('sha256', $path);
    return is_string($hash) && $hash !== '' ? $hash : null;
}

$options = getopt('', ['apply', 'limit::', 'ids::', 'force']);
$apply = array_key_exists('apply', $options);
$force = array_key_exists('force', $options);
$limit = isset($options['limit']) ? max(1, (int) $options['limit']) : 0;
$ids = parseBackfillIds($options['ids'] ?? null);

$application = Omeka\Mvc\Application::init(require OMEKA_PATH . '/application/config/application.config.php');
$services = $application->getServiceManager();
$entityManager = $services->get('Omeka\EntityManager');
$auth = $services->get('Omeka\AuthenticationService');
$config = $services->get('Config');
$basePath = (string) ($config['file_store']['local']['base_path'] ?? (OMEKA_PATH . '/files'));

$adminUser = $entityManager->getRepository(User::class)->findOneBy([
    'role' => 'global_admin',
    'isActive' => true,
], ['id' => 'ASC']);
if (!$adminUser instanceof User) {
    failBackfill('No active global_admin user found in Omeka');
}
$auth->getStorage()->write($adminUser);

$connection = $entityManager->getConnection();
$rows = $connection->fetchAllAssociative('SELECT id, data FROM media');
$usedNormalized = [];
$sequenceMax = [];
foreach ($rows as $row) {
    $data = parseBackfillData($row['data'] ?? null);
    $normalized = trim((string) ($data['normalized_filename'] ?? ''));
    if ($normalized === '') {
        continue;
    }
    $usedNormalized[$normalized] = true;
    $parsed = parseNormalizedToken($normalized);
    if (!$parsed) {
        continue;
    }
    $category = $parsed['category'];
    $date = $parsed['date'];
    $sequence = $parsed['sequence'];
    if (!isset($sequenceMax[$category])) {
        $sequenceMax[$category] = [];
    }
    if (!isset($sequenceMax[$category][$date]) || $sequence > $sequenceMax[$category][$date]) {
        $sequenceMax[$category][$date] = $sequence;
    }
}

$repo = $entityManager->getRepository(Media::class);
$qb = $repo->createQueryBuilder('m')
    ->where('m.storageId IS NOT NULL')
    ->orderBy('m.created', 'ASC')
    ->addOrderBy('m.id', 'ASC');

if ($ids !== []) {
    $qb->andWhere('m.id IN (:ids)')->setParameter('ids', $ids);
}
if ($limit > 0) {
    $qb->setMaxResults($limit);
}

$targets = $qb->getQuery()->getResult();

$summary = [
    'mode' => $apply ? 'apply' : 'dry-run',
    'force' => $force,
    'base_path' => $basePath,
    'scanned' => 0,
    'updated' => 0,
    'skipped' => 0,
    'checksum_computed' => 0,
    'checksum_unreadable' => 0,
    'changes' => [],
];

$batch = 0;
foreach ($targets as $media) {
    if (!$media instanceof Media) {
        continue;
    }
    $summary['scanned']++;

    $data = $media->getData();
    if (!is_array($data)) {
        $data = [];
    }

    $change = [
        'media_id' => (int) $media->getId(),
        'fields' => [],
    ];

    $category = inferCategory($media, $data);
    $date = mediaDateToken($media);

    $normalized = trim((string) ($data['normalized_filename'] ?? ''));
    if ($normalized === '' || $force) {
        $sequenceMax[$category][$date] = (int) ($sequenceMax[$category][$date] ?? 0);
        do {
            $sequenceMax[$category][$date]++;
            $candidate = sprintf('nul-%s-%s-%03d', $category, $date, $sequenceMax[$category][$date]);
        } while (isset($usedNormalized[$candidate]));
        $usedNormalized[$candidate] = true;
        $data['normalized_filename'] = $candidate;
        $change['fields']['normalized_filename'] = $candidate;
    }

    $existingCategory = trim((string) ($data['media_category'] ?? ''));
    if ($existingCategory === '' || $force) {
        $data['media_category'] = $category;
        $change['fields']['media_category'] = $category;
    }

    $originalFilename = determineOriginalFilename($media, $data);
    $existingOriginal = trim((string) ($data['original_filename'] ?? ''));
    if ($existingOriginal === '' || $force) {
        $data['original_filename'] = $originalFilename;
        $change['fields']['original_filename'] = $originalFilename;
    }

    $checksum = trim((string) $media->getSha256());
    if ($checksum === '' || $force) {
        $computed = computeChecksumIfReadable($media, $basePath);
        if ($computed !== null) {
            $data['sha256'] = $computed;
            $media->setSha256($computed);
            $change['fields']['sha256'] = $computed;
            $summary['checksum_computed']++;
        } else {
            $summary['checksum_unreadable']++;
        }
    } else {
        if ((trim((string) ($data['sha256'] ?? '')) === '' || $force) && $checksum !== '') {
            $data['sha256'] = $checksum;
            $change['fields']['sha256'] = $checksum;
        }
    }

    if ($change['fields'] === []) {
        $summary['skipped']++;
        continue;
    }

    if ($apply) {
        $media->setData($data);
        $entityManager->persist($media);
        $batch++;
        if ($batch >= 100) {
            $entityManager->flush();
            $entityManager->clear(Media::class);
            $batch = 0;
        }
    }

    $summary['updated']++;
    $summary['changes'][] = $change;
}

if ($apply && $batch > 0) {
    $entityManager->flush();
}

echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
