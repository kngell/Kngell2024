<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

class CleanupProductImageCacheListener extends AbstractImageCacheCleanupListener
{
    public function __construct(
        ImageCacheFactory $imageCacheFactory,
        private EntityCacheFactory $productCacheFactory,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($imageCacheFactory, $logger);
    }

    protected function getOldImageUrl(Entity $entity): null|string|array
    {
        return $entity instanceof Product
            ? $entity->getMainImage()
            : null;
    }

    protected function getNewImageUrl(array $payload): null|string
    {
        return $payload['form_data']['main_image'] ?? null;
    }

    protected function getCacheManager(): EntityCaching
    {
        return $this->productCacheFactory->create(EntityKey::PRODUCT);
    }

    protected function getServiceClass(): string
    {
        return ProductService::class;
    }

    protected function getEntityType(): string
    {
        return ProductShow::class;
    }
}