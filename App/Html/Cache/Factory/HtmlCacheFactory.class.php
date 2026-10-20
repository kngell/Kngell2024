<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

class HtmlCacheFactory
{
    private const string HTML_CACHE_FOLDER = 'html_cache';
    private const string DATA_CACHE_FOLDER = 'data_cache';

    // HTML cache subfolders
    private const string HTML_PAGES = 'html_pages';
    private const string HTML_SECTIONS = 'sections';
    private const string HTML_COMPONENTS = 'components';

    // Data cache subfolders
    private const string DATA_CART = 'cart';
    private const string DATA_API = 'api';
    private const string DATA_CALCULATIONS = 'calculations';

    public function __construct(
        private readonly CacheManager $cacheManager,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    // ─── HTML Cache ──────────────────────────────────────────────

    public function createPageCache(): HtmlCacheManager
    {
        return new HtmlCacheManager(
            $this->createCacheInstance(self::HTML_CACHE_FOLDER, self::HTML_PAGES),
            $this->logger,
        );
    }

    public function createSectionCache(): HtmlCacheManager
    {
        return new HtmlCacheManager(
            $this->createCacheInstance(self::HTML_CACHE_FOLDER, self::HTML_SECTIONS),
            $this->logger,
        );
    }

    public function createComponentCache(): HtmlCacheManager
    {
        return new HtmlCacheManager(
            $this->createCacheInstance(self::HTML_CACHE_FOLDER, self::HTML_COMPONENTS),
            $this->logger,
        );
    }

    // ─── Data Cache ──────────────────────────────────────────────

    public function createCartSummaryCache(): DataCacheManager
    {
        return new DataCacheManager(
            $this->createCacheInstance(self::DATA_CACHE_FOLDER, self::DATA_CART),
            $this->logger,
        );
    }

    public function createApiCache(): DataCacheManager
    {
        return new DataCacheManager(
            $this->createCacheInstance(self::DATA_CACHE_FOLDER, self::DATA_API),
            $this->logger,
        );
    }

    public function createCalculationCache(): DataCacheManager
    {
        return new DataCacheManager(
            $this->createCacheInstance(self::DATA_CACHE_FOLDER, self::DATA_CALCULATIONS),
            $this->logger,
        );
    }

    // ─── Custom Caches ──────────────────────────────────────────

    public function createCustomHtmlCache(string $subfolder): HtmlCacheManager
    {
        return new HtmlCacheManager(
            $this->createCacheInstance(self::HTML_CACHE_FOLDER, $subfolder),
            $this->logger,
        );
    }

    public function createCustomDataCache(string $subfolder): DataCacheManager
    {
        return new DataCacheManager(
            $this->createCacheInstance(self::DATA_CACHE_FOLDER, $subfolder),
            $this->logger,
        );
    }

    // ─── Utility ─────────────────────────────────────────────────

    public function purgeHtmlCaches(): bool
    {
        return $this->purgeCacheFolder(self::HTML_CACHE_FOLDER);
    }

    public function purgeDataCaches(): bool
    {
        return $this->purgeCacheFolder(self::DATA_CACHE_FOLDER);
    }

    public function purgeAll(): bool
    {
        return $this->purgeHtmlCaches() && $this->purgeDataCaches();
    }

    // ─── Private Helpers ─────────────────────────────────────────

    private function createCacheInstance(string $folder, string $subfolder): CacheInterface
    {
        return $this->cacheManager->createCache($folder . DS . $subfolder);
    }

    private function purgeCacheFolder(string $folder): bool
    {
        $cacheManager = new CacheManager(
            serializer: $this->cacheManager->getSerializer(),
            baseCachePath: STORAGE . 'cache' . DS,
            cacheFolder: $folder,
        );

        return $cacheManager->purgeAllCaches();
    }
}
