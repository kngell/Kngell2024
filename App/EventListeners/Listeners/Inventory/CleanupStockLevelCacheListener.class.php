<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * Invalidates the StockLevelService page cache after stock movements are
 * synchronized for a stock event.
 *
 * Wired at priority 15 — after SyncStockMovementsListener (priority 20).
 *
 * Because StockLevelService locators are dynamic tuple-set strings, we
 * always flush all pages for the service. This is safe: cache is short-lived
 * (5-min TTL safety net) and rarely used in practice.
 */
final class CleanupStockLevelCacheListener extends AbstractSectionCacheCleanupListener
{
    public function __construct(
        private readonly EntityCacheFactory $cacheFactory,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($logger);
    }

    protected function getCacheManager(): EntityCaching
    {
        return $this->cacheFactory->create(EntityKey::STOCK_LEVEL);
    }

    protected function getServiceClass(): string
    {
        return StockLevelService::class;
    }

    protected function getEntityType(): string
    {
        return StockLevel::class;
    }

    /**
     * Force "all pages" invalidation on update — the event payload has no
     * meaningful page target for StockLevelService's dynamic tuple locators.
     */
    protected function handleUpdate(EventInterface $event): void
    {
        $this->getCacheManager()->invalidateAllPages($this->getServiceClass());

        $this->logger?->info('Stock levels cache flushed after movement sync', [
            'entity_type' => $this->getEntityType(),
            'entity_id' => $event->getData()->getEntityId(),
        ]);
    }
}