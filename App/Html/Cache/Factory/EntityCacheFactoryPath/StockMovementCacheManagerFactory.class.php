<?php

declare(strict_types=1);

class StockMovementCacheManagerFactory extends AbstractEntityCacheFactory
{
    private const string CACHE_FOLDER = 'stock_movement';
    private const string ENTITY_CLASS = StockMovement::class;

    #[Override]
    protected function pageTTl(): int
    {
        return 3600;
    }

    #[Override]
    protected function entityTtl(): int
    {
        return 3600;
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
        return 'stock_section';
    }
}