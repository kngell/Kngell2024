<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

class HtmlCacheManager extends AbstractCacheManager
{
    private const string PREFIX = 'html';
    private const int TTL = 300; // 5 minutes

    public function __construct(CacheInterface $cache, ?LoggerInterface $logger = null)
    {
        parent::__construct($cache, $logger);
    }

    protected function validateData(mixed $data): bool
    {
        return is_string($data);
    }

    protected static function getCachePrefix(): string
    {
        return self::PREFIX;
    }

    protected static function getDefaultTtl(): int
    {
        return self::TTL;
    }
}
