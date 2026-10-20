<?php

declare(strict_types=1);

final readonly class EntityCacheConfig
{
    public function __construct(
        public string $folder,
        public string $subFolder,
        public int $pageTtl,
        public int $entityTtl,
    ) {
    }
}