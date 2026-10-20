<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

class CleanupStockEventCacheListener extends AbstractSectionCacheCleanupListener
{
    public function __construct(
        private EntityCacheFactory $cacheFactory,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($logger);
    }

    protected function getCacheManager(): EntityCaching
    {
        return $this->cacheFactory->create(EntityKey::STOCK_EVENT);
    }

    protected function getServiceClass(): string
    {
        return StockEventService::class;
    }

    protected function getEntityType(): string
    {
        return StockEventShow::class;
    }
}