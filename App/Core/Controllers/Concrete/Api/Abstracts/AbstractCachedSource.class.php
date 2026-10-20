<?php

declare(strict_types=1);

abstract class AbstractCachedSource
{
    protected const CACHE_DURATION_DEVELOPMENT = 300;
    protected const CACHE_DURATION_PRODUCTION = 3600;

    protected string $configType = 'generic';

    public function __construct(
        protected CacheInterface $cache,
    ) {
    }

    public function clearCache(string $source): bool
    {
        $cacheKey = $this->generateValidCacheKey($source, []);
        return $this->cache->delete($cacheKey);
    }

    /**
     * Return cached data for $source, or generate + cache it.
     *
     * @param  callable():array $generator
     */
    protected function getCachedOrGenerate(string $source, callable $generator, array $options = []): array
    {
        $cacheKey = $this->generateValidCacheKey($source, $options);

        if ($cached = $this->cache->get($cacheKey)) {
            if ($this->isCacheValid($cached, $source)) {
                return $cached;
            }
        }

        $data = $generator();
        $data = $this->addMetadata($data, $source);

        $duration = $this->getCacheDuration();
        $this->cache->set($cacheKey, $data, $duration);

        return $data;
    }

    private function generateValidCacheKey(string $source, array $options): string
    {
        $base = 'export_' . $this->configType;

        $sourceId = $this->getSourceIdentifier($source);

        $optionsHash = '';
        if (!empty($options)) {
            $optionsHash = '_' . substr(md5(json_encode($options)), 0, 8);
        }

        $env = preg_replace('/[^a-zA-Z0-9]/', '_', Environment::get('APP_ENV', 'prod'));

        $key = $base . '_' . $sourceId . $optionsHash . '_' . $env;

        $key = preg_replace('/[^a-zA-Z0-9_\.]/', '_', $key);

        if (strlen($key) > 64) {
            $key = substr($key, 0, 64);
        }

        return $key;
    }

    private function getSourceIdentifier(string $source): string
    {
        if (str_contains($source, '/') || str_contains($source, '\\')) {
            $sourceId = basename($source);
            $sourceId = pathinfo($sourceId, PATHINFO_FILENAME);
        } else {
            $sourceId = $source;
        }

        $sourceId = preg_replace('/[^a-zA-Z0-9]/', '_', $sourceId);

        if (empty($sourceId)) {
            $sourceId = 'default';
        }

        return $sourceId;
    }

    private function isCacheValid(array $cachedData, string $source): bool
    {
        $recordedPath = $cachedData['_metadata']['source_file'] ?? null;
        $path = $recordedPath ?? $source;

        if (!file_exists($path)) {
            return $recordedPath === null;
        }

        $currentMTime = filemtime($path);
        $cachedMTime = $cachedData['_metadata']['source_mtime'] ?? 0;

        return $currentMTime <= $cachedMTime;
    }

    private function addMetadata(array $data, string $source): array
    {
        $metadata = [
            'timestamp' => time(),
            'environment' => Environment::get('APP_ENV', 'unknown'),
            'config_type' => $this->configType,
            'source' => $source,
        ];

        $path = is_string($data['path'] ?? null) ? $data['path'] : $source;

        if (file_exists($path)) {
            $metadata['source_file'] = $path;
            $metadata['source_mtime'] = filemtime($path);
        }

        return array_merge($data, ['_metadata' => $metadata]);
    }

    private function getCacheDuration(): int
    {
        return Environment::isProduction()
            ? self::CACHE_DURATION_PRODUCTION
            : self::CACHE_DURATION_DEVELOPMENT;
    }
}