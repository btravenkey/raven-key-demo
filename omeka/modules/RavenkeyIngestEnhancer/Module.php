<?php

declare(strict_types=1);

namespace RavenkeyIngestEnhancer;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Laminas\EventManager\Event;
use Laminas\EventManager\SharedEventManagerInterface;
use Laminas\View\Renderer\PhpRenderer;
use Omeka\Api\Representation\MediaRepresentation;
use Omeka\Entity\Media;
use Omeka\Module\AbstractModule;

class Module extends AbstractModule
{
    private const PREFIX = 'nul';
    private const DEFAULT_CATEGORY = 'document';
    private const SUPPORTED_CATEGORIES = [
        'audio',
        'photo',
        'language-text',
        'video',
        'document',
        'transcript',
    ];

    public function attachListeners(SharedEventManagerInterface $sharedEventManager): void
    {
        // Run after API CREATE for media so file is finalized in storage.
        $sharedEventManager->attach(
            'Omeka\\Api\\Adapter\\MediaAdapter',
            'api.create.post',
            [$this, 'onMediaCreatePost']
        );

        // Add Ravenkey ingest metadata to admin media sidebars/details.
        $sharedEventManager->attach(
            'Omeka\\Controller\\Admin\\Media',
            'view.show.sidebar',
            [$this, 'onAdminMediaView']
        );
        $sharedEventManager->attach(
            'Omeka\\Controller\\Admin\\Media',
            'view.details',
            [$this, 'onAdminMediaView']
        );
        $sharedEventManager->attach(
            'Omeka\\Controller\\Admin\\Media',
            'view.edit.form.after',
            [$this, 'onAdminMediaView']
        );
    }

    public function onMediaCreatePost(Event $event): void
    {
        $response = $event->getParam('response');
        if (!$response) {
            return;
        }

        $media = $response->getContent();
        if (!$media instanceof Media) {
            return;
        }

        if (!$media->hasOriginal() || !$media->getStorageId()) {
            return;
        }

        $storePath = $this->getOriginalStoragePath($media);
        if (!is_readable($storePath)) {
            $this->logWarning(sprintf(
                '[RavenkeyIngestEnhancer] Final media file is not readable for checksum: media_id=%d path=%s',
                (int) $media->getId(),
                $storePath
            ));
            return;
        }

        // Compute checksum from the finalized stored file, never from tmp upload files.
        $checksum = hash_file('sha256', $storePath);
        if (!is_string($checksum) || $checksum === '') {
            $this->logWarning(sprintf(
                '[RavenkeyIngestEnhancer] Failed to compute checksum: media_id=%d path=%s',
                (int) $media->getId(),
                $storePath
            ));
            return;
        }

        $request = $event->getParam('request');
        $requestData = (is_object($request) && method_exists($request, 'getContent'))
            ? (array) $request->getContent()
            : [];
        $category = $this->determineMediaCategory($media, $requestData);
        $originalFilename = $this->determineOriginalFilename($media);
        $date = $this->getMediaDateToken($media);
        $lockKey = sprintf('rk_ingest_seq_%s_%s_%s', self::PREFIX, $category, $date);

        try {
            $this->withAdvisoryLock($lockKey, function () use (
                $media,
                $category,
                $date,
                $checksum,
                $originalFilename
            ): void {
                $normalized = $this->buildNormalizedFilename($media, $category, $date);

                $data = $media->getData();
                if (!is_array($data)) {
                    $data = [];
                }
                $data['sha256'] = $checksum;
                $data['normalized_filename'] = $normalized;
                $data['original_filename'] = $originalFilename;
                $data['media_category'] = $category;

                $media->setSha256($checksum);
                $media->setData($data);

                // Persist while lock is held so sequence remains collision-safe.
                $entityManager = $this->getServiceLocator()->get('Omeka\\EntityManager');
                $entityManager->persist($media);
                $entityManager->flush();
            });
        } catch (\Throwable $throwable) {
            $this->logWarning(sprintf(
                '[RavenkeyIngestEnhancer] Failed to persist ingest metadata: media_id=%d error=%s',
                (int) $media->getId(),
                $throwable->getMessage()
            ));
        }
    }

    public function onAdminMediaView(Event $event): void
    {
        $target = $event->getTarget();
        if (!$target instanceof PhpRenderer) {
            return;
        }

        $media = $this->resolveMediaFromViewEvent($event);
        if (!$media) {
            return;
        }

        $target->headStyle()->appendStyle(<<<'CSS'
.rk-ingest-field code {
  user-select: all;
  word-break: break-all;
}
CSS);

        echo $this->renderAdminMetadataBlock($target, $media);
    }

    private function resolveMediaFromViewEvent(Event $event): ?MediaRepresentation
    {
        $entity = $event->getParam('entity');
        if ($entity instanceof MediaRepresentation) {
            return $entity;
        }

        $target = $event->getTarget();
        if (!$target instanceof PhpRenderer) {
            return null;
        }

        $vars = $target->vars();
        $media = $vars->offsetGet('media');
        if ($media instanceof MediaRepresentation) {
            return $media;
        }
        $resource = $vars->offsetGet('resource');
        if ($resource instanceof MediaRepresentation) {
            return $resource;
        }
        return null;
    }

    private function renderAdminMetadataBlock(PhpRenderer $view, MediaRepresentation $media): string
    {
        $escape = $view->plugin('escapeHtml');
        $translate = $view->plugin('translate');
        $data = $media->mediaData();
        if (!is_array($data)) {
            $data = [];
        }

        $originalFilename = (string) ($data['original_filename'] ?? $this->determineOriginalFilenameFromRepresentation($media));
        $normalizedFilename = (string) ($data['normalized_filename'] ?? '');
        $checksum = (string) ($data['sha256'] ?? $media->sha256() ?? '');
        $category = (string) ($data['media_category'] ?? '');

        return sprintf(
            '<div class="meta-group rk-ingest-field"><h4>%s</h4><div class="value"><code>%s</code></div></div>
            <div class="meta-group rk-ingest-field"><h4>%s</h4><div class="value"><code>%s</code></div></div>
            <div class="meta-group rk-ingest-field"><h4>%s</h4><div class="value"><code>%s</code></div></div>
            <div class="meta-group rk-ingest-field"><h4>%s</h4><div class="value"><code>%s</code></div></div>
            <div class="meta-group rk-ingest-field"><div class="value"><small>%s</small></div></div>',
            $escape($translate('Original filename')),
            $escape($originalFilename),
            $escape($translate('Normalized filename')),
            $escape($normalizedFilename),
            $escape($translate('SHA-256 checksum')),
            $escape($checksum),
            $escape($translate('Media category')),
            $escape($category),
            $escape($translate('Normalized filename is a system identifier for this media record; keep descriptive context in standard metadata fields.'))
        );
    }

    private function getOriginalStoragePath(Media $media): string
    {
        $config = $this->getServiceLocator()->get('Config');
        $basePath = $config['file_store']['local']['base_path'] ?? null;
        if (!$basePath) {
            $basePath = OMEKA_PATH . '/files';
        }

        return sprintf('%s/%s', rtrim($basePath, '/'), $this->getOriginalRelativePath($media));
    }

    private function getOriginalRelativePath(Media $media): string
    {
        // Use the same final filename Omeka serves for original derivatives.
        $filename = (string) $media->getFilename();
        if ($filename !== '') {
            return 'original/' . $filename;
        }

        $fallback = (string) $media->getStorageId();
        $extension = $media->getExtension();
        if ($extension) {
            $fallback .= '.' . $extension;
        }
        return 'original/' . $fallback;
    }

    private function determineMediaCategory(Media $media, array $requestData): string
    {
        // Priority 1: explicit category passed in request payload/data.
        $explicit = $this->normalizeCategoryToken(
            $requestData['media_category']
                ?? $requestData['category']
                ?? null
        );
        if ($explicit) {
            return $explicit;
        }

        $data = $media->getData();
        if (is_array($data)) {
            $explicitFromData = $this->normalizeCategoryToken(
                $data['media_category'] ?? $data['category'] ?? null
            );
            if ($explicitFromData) {
                return $explicitFromData;
            }
        }

        // Priority 2: infer from resource template/custom metadata values.
        $fromTemplate = $this->categoryFromTemplateAndValues($media);
        if ($fromTemplate) {
            return $fromTemplate;
        }

        // Priority 3: MIME fallback.
        return $this->categoryFromMime($media->getMediaType());
    }

    private function categoryFromTemplateAndValues(Media $media): ?string
    {
        $candidates = [];
        if ($media->getResourceTemplate()) {
            $candidates[] = (string) $media->getResourceTemplate()->getLabel();
        }
        if ($media->getResourceClass()) {
            $candidates[] = (string) $media->getResourceClass()->getLabel();
            $candidates[] = (string) $media->getResourceClass()->getLocalName();
        }
        foreach ($media->getValues() as $value) {
            if ($value->getValueResource()) {
                $candidates[] = (string) $value->getValueResource()->getTitle();
            }
            if ($value->getValue()) {
                $candidates[] = (string) $value->getValue();
            }
        }

        $joined = strtolower(implode(' ', $candidates));
        if ($joined === '') {
            return null;
        }

        if (str_contains($joined, 'language-text') || str_contains($joined, 'language text')) {
            return 'language-text';
        }
        if (str_contains($joined, 'transcript')) {
            return 'transcript';
        }
        if (str_contains($joined, 'audio') || str_contains($joined, 'oral history')) {
            return 'audio';
        }
        if (str_contains($joined, 'photo') || str_contains($joined, 'image') || str_contains($joined, 'photograph')) {
            return 'photo';
        }
        if (str_contains($joined, 'video') || str_contains($joined, 'film')) {
            return 'video';
        }
        if (str_contains($joined, 'document') || str_contains($joined, 'text')) {
            return 'document';
        }
        return null;
    }

    private function categoryFromMime(?string $mime): string
    {
        $mime = strtolower((string) $mime);
        if ($mime === '') {
            return self::DEFAULT_CATEGORY;
        }
        if (str_starts_with($mime, 'audio/')) {
            return 'audio';
        }
        if (str_starts_with($mime, 'image/')) {
            return 'photo';
        }
        if (str_starts_with($mime, 'video/')) {
            return 'video';
        }
        if ($mime === 'text/plain' || $mime === 'text/markdown') {
            return 'language-text';
        }
        if (str_starts_with($mime, 'text/')) {
            return 'document';
        }
        if (str_contains($mime, 'pdf')
            || str_contains($mime, 'msword')
            || str_contains($mime, 'officedocument')) {
            return 'document';
        }
        return self::DEFAULT_CATEGORY;
    }

    private function normalizeCategoryToken($raw): ?string
    {
        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }

        $token = strtolower(trim($raw));
        $token = preg_replace('/[^a-z0-9]+/', '-', $token) ?? '';
        $token = trim($token, '-');
        if ($token === '') {
            return null;
        }

        if (in_array($token, self::SUPPORTED_CATEGORIES, true)) {
            return $token;
        }
        return null;
    }

    private function buildNormalizedFilename(Media $media, string $category, string $date): string
    {
        $prefix = sprintf('%s-%s-%s-', self::PREFIX, $category, $date);
        $nextSequence = $this->nextSequenceForDayAndCategory($media, $category, $date);

        // Keep incrementing until we avoid collisions with existing metadata values.
        $candidate = sprintf('%s%03d', $prefix, $nextSequence);
        while ($this->normalizedFilenameExists($media, $candidate)) {
            $nextSequence++;
            $candidate = sprintf('%s%03d', $prefix, $nextSequence);
        }

        return $candidate;
    }

    private function getMediaDateToken(Media $media): string
    {
        $created = $media->getCreated();
        return ($created instanceof DateTimeInterface)
            ? (new DateTimeImmutable($created->format('c')))->setTimezone(new DateTimeZone('UTC'))->format('Ymd')
            : (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Ymd');
    }

    private function nextSequenceForDayAndCategory(Media $media, string $category, string $date): int
    {
        $entityManager = $this->getServiceLocator()->get('Omeka\\EntityManager');
        $start = DateTimeImmutable::createFromFormat('Ymd H:i:s', $date . ' 00:00:00', new DateTimeZone('UTC'));
        $end = $start ? $start->modify('+1 day') : null;
        if (!$start || !$end) {
            return 1;
        }

        $queryBuilder = $entityManager->createQueryBuilder();
        $queryBuilder
            ->select('m')
            ->from(Media::class, 'm')
            ->where('m.created >= :start')
            ->andWhere('m.created < :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end);

        $pattern = sprintf(
            '/^%s-%s-%s-(\d{3})(?:-v\d{2})?$/',
            preg_quote(self::PREFIX, '/'),
            preg_quote($category, '/'),
            preg_quote($date, '/')
        );

        $max = 0;
        foreach ($queryBuilder->getQuery()->getResult() as $existingMedia) {
            if (!$existingMedia instanceof Media || $existingMedia->getId() === $media->getId()) {
                continue;
            }
            $existingData = $existingMedia->getData();
            if (!is_array($existingData)) {
                continue;
            }
            $normalized = $existingData['normalized_filename'] ?? null;
            if (!is_string($normalized)) {
                continue;
            }
            if (!preg_match($pattern, $normalized, $matches)) {
                continue;
            }
            $seq = (int) ($matches[1] ?? 0);
            if ($seq > $max) {
                $max = $seq;
            }
        }

        return $max + 1;
    }

    private function normalizedFilenameExists(Media $media, string $normalized): bool
    {
        $entityManager = $this->getServiceLocator()->get('Omeka\\EntityManager');
        $queryBuilder = $entityManager->createQueryBuilder();
        $queryBuilder
            ->select('m')
            ->from(Media::class, 'm');

        foreach ($queryBuilder->getQuery()->getResult() as $existingMedia) {
            if (!$existingMedia instanceof Media || $existingMedia->getId() === $media->getId()) {
                continue;
            }
            $existingData = $existingMedia->getData();
            if (!is_array($existingData)) {
                continue;
            }
            if (($existingData['normalized_filename'] ?? null) === $normalized) {
                return true;
            }
        }
        return false;
    }

    /**
     * Serialize sequence assignment across concurrent uploads using DB advisory locks.
     * This avoids duplicate normalized filenames for same date/category under race.
     */
    private function withAdvisoryLock(string $key, callable $callback): void
    {
        $entityManager = $this->getServiceLocator()->get('Omeka\\EntityManager');
        $connection = $entityManager->getConnection();
        if (!$connection instanceof Connection) {
            $callback();
            return;
        }

        $lockAcquired = false;
        try {
            $result = $connection->fetchOne('SELECT GET_LOCK(?, 10)', [$key]);
            $lockAcquired = ((string) $result === '1');
            if (!$lockAcquired) {
                $this->logWarning(sprintf(
                    '[RavenkeyIngestEnhancer] Could not acquire advisory lock (%s), proceeding without lock.',
                    $key
                ));
            }
            $callback();
        } finally {
            if ($lockAcquired) {
                try {
                    $connection->executeQuery('SELECT RELEASE_LOCK(?)', [$key]);
                } catch (\Throwable $throwable) {
                    $this->logWarning(sprintf(
                        '[RavenkeyIngestEnhancer] Failed to release advisory lock (%s): %s',
                        $key,
                        $throwable->getMessage()
                    ));
                }
            }
        }
    }

    private function determineOriginalFilename(Media $media): string
    {
        $source = (string) $media->getSource();
        if ($source === '') {
            return (string) $media->getFilename();
        }
        return $this->extractFilename($source);
    }

    private function determineOriginalFilenameFromRepresentation(MediaRepresentation $media): string
    {
        $source = (string) $media->source();
        if ($source === '') {
            return (string) ($media->filename() ?? '');
        }
        return $this->extractFilename($source);
    }

    private function extractFilename(string $source): string
    {
        $path = parse_url($source, PHP_URL_PATH);
        if (is_string($path) && $path !== '') {
            return basename($path);
        }
        return basename($source);
    }

    private function logWarning(string $message): void
    {
        try {
            $this->getServiceLocator()->get('Omeka\\Logger')->warn($message);
        } catch (\Throwable $throwable) {
            // Never fail ingest flow because logging isn't available.
        }
    }
}
