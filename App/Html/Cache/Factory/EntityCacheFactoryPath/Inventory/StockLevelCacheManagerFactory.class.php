<?php

declare(strict_types=1);

final class StockLevelCacheManagerFactory extends AbstractEntityCacheFactory
{
    private const string CACHE_FOLDER = 'stock';
    private const string ENTITY_CLASS = StockLevel::class;

    #[Override]
    protected function pageTTl(): int
    {
        // Short TTL — stock levels change on every save. Even if the
        // CleanupStockLevelCacheListener fails, staleness is capped at 5 min.
        return 300;
    }

    #[Override]
    protected function entityTtl(): int
    {
        return 300;
    }

    protected function cacheFolder(): string
    {
        return self::CACHE_FOLDER;
    }

    protected function entityClass(): string
    {
        return self::ENTITY_CLASS;
    }

    protected function cacheSubFolder(): string
    {
        return 'stock_level';
    }
}
