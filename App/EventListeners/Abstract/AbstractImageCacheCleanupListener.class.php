<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

abstract class AbstractImageCacheCleanupListener extends AbstractSectionCacheCleanupListener
{
    public function __construct(
        protected ImageCacheFactory $imageCacheFactory,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($logger);
    }

    protected function handleUpdate(EventInterface $event): void
    {
        parent::handleUpdate($event);

        $payload = $event->getParams();
        $entityId = $event->getData()->getEntityId();
        $oldEntity = $event->getData()->getModelData()['old_entity_snapshot'] ?? null;

        if (!$oldEntity || !$entityId || $event->getData()->wasSkipped()) {
            return;
        }

        $oldImageUrl = $this->getOldImageUrl($oldEntity);
        $newImageUrl = $this->getNewImageUrl($payload);

        if ($oldImageUrl !== null && $oldImageUrl !== $newImageUrl) {
            $this->cleanupImageCache($oldImageUrl, $entityId, $this->getPageTarget($payload));
        }
    }

    protected function handleDelete(EventInterface $event): void
    {
        parent::handleDelete($event);

        $oldEntity = $event->getObject();

        if (!$oldEntity) {
            return;
        }

        $oldImageUrl = $this->getOldImageUrl($oldEntity);

        if ($oldImageUrl === null) {
            return;
        }

        $entityId = (int) $oldEntity->getEntityPrimarykeyValue();
        $pageTarget = $event->getData()->getPageTarget();

        $this->cleanupImageCache($oldImageUrl, $entityId, $pageTarget);
    }

    /**
     * Clean up image cache for a single image or a collection of images.
     */
    protected function cleanupImageCache(null|string|array $oldImageUrl, int $entityId, ?string $pageTarget): void
    {
        $imageCache = $this->imageCacheFactory->create('images');
        $totalDeleted = 0;

        foreach ($this->normalizeImageUrls($oldImageUrl) as $imageUrl) {
            $deletedCount = $imageCache->deleteImageCache($imageUrl);
            $totalDeleted += $deletedCount;

            $this->logger?->info('Image cache cleaned', [
                'entity_type' => $this->getEntityType(),
                'entity_id' => $entityId,
                'image' => basename($imageUrl),
                'page' => $pageTarget,
                'variants_deleted' => $deletedCount,
            ]);
        }

        if ($totalDeleted > 0) {
            $this->logger?->info('Image cache cleanup complete', [
                'entity_type' => $this->getEntityType(),
                'entity_id' => $entityId,
                'page' => $pageTarget,
                'variants_deleted' => $totalDeleted,
            ]);
        }
    }

    abstract protected function getOldImageUrl(Entity $entity): null|string|array;

    abstract protected function getNewImageUrl(array $payload): null|string|array;

    /**
     * @return string[] flat list of image URLs
     */
    private function normalizeImageUrls(null|string|array $image): array
    {
        if ($image === null) {
            return [];
        }

        if (is_string($image)) {
            return [$image];
        }

        $urls = [];

        foreach ($image as $entry) {
            $url = is_array($entry) ? ($entry['url'] ?? null) : $entry;

            if (is_string($url) && $url !== '') {
                $urls[] = $url;
            }
        }

        return $urls;
    }
}