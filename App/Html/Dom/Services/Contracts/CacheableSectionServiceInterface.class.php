<?php

declare(strict_types=1);

interface CacheableSectionServiceInterface
{
    public function clearAllCaches(): bool;

    public function getCacheStats(): array;

    /**
     * @param string[] $identifiers
     */
    public function warmupCache(array $identifiers): int;
}