<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

abstract class AbstractCacheManager
{
    private CacheInterface $cache;
    private ?LoggerInterface $logger;
    private array $cachedData = [];
    private array $cacheHits = [];
    private array $cacheMisses = [];

    public function __construct(CacheInterface $cache, ?LoggerInterface $logger = null)
    {
        $this->cache = $cache;
        $this->logger = $logger;
    }

    public function get(string $identifier, array $context = []): mixed
    {
        $cacheKey = $this->buildCacheKey($identifier, $context);

        // Check memory cache
        if (array_key_exists($cacheKey, $this->cachedData)) {
            $this->cacheHits[$cacheKey] = true;
            $this->logDebug('Cache hit (memory)', ['key' => $cacheKey]);
            return $this->cachedData[$cacheKey];
        }

        try {
            $data = $this->cache->get($cacheKey);

            if ($data !== null && $this->validateData($data)) {
                $this->cachedData[$cacheKey] = $data;
                $this->cacheHits[$cacheKey] = true;
                $this->logDebug('Cache hit (storage)', ['key' => $cacheKey]);
                return $data;
            }
        } catch (Exception $e) {
            $this->logError('Error reading cache', [
                'key' => $cacheKey,
                'error' => $e->getMessage(),
            ]);
        }

        $this->cacheMisses[$cacheKey] = true;
        $this->logDebug('Cache miss', ['key' => $cacheKey]);
        return null;
    }

    public function set(string $identifier, mixed $data, array $context = [], ?int $ttl = null): bool
    {
        $cacheKey = $this->buildCacheKey($identifier, $context);
        $ttl = $ttl ?? static::getDefaultTtl();

        // Validate data before storing
        if (!$this->validateData($data)) {
            $this->logError('Invalid data for caching', [
                'key' => $cacheKey,
                'type' => gettype($data),
            ]);
            return false;
        }

        // Store in memory
        $this->cachedData[$cacheKey] = $data;

        try {
            $success = $this->cache->set($cacheKey, $data, $ttl);

            if ($success) {
                $this->logDebug('Cache set', [
                    'key' => $cacheKey,
                    'ttl' => $ttl,
                    'type' => gettype($data),
                ]);
            }

            return $success;
        } catch (Exception $e) {
            $this->logError('Error writing cache', [
                'key' => $cacheKey,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function getMultiple(array $identifiers, array $context = []): array
    {
        $results = [];
        $cacheKeys = [];
        $missingKeys = [];

        foreach ($identifiers as $identifier) {
            $cacheKey = $this->buildCacheKey($identifier, $context);
            $cacheKeys[$identifier] = $cacheKey;

            if (array_key_exists($cacheKey, $this->cachedData)) {
                $results[$identifier] = $this->cachedData[$cacheKey];
                $this->cacheHits[$cacheKey] = true;
            } else {
                $results[$identifier] = null;
                $missingKeys[$identifier] = $cacheKey;
            }
        }

        if (!empty($missingKeys)) {
            try {
                $cachedItems = $this->cache->getMultiple(array_values($missingKeys));

                foreach ($cachedItems as $cacheKey => $data) {
                    $identifier = array_search($cacheKey, $missingKeys);
                    if ($identifier !== false && $this->validateData($data)) {
                        $results[$identifier] = $data;
                        $this->cachedData[$cacheKey] = $data;
                        $this->cacheHits[$cacheKey] = true;
                    }
                }
            } catch (Exception $e) {
                $this->logError('Error reading multiple from cache', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $results;
    }

    public function setMultiple(array $items, array $context = [], ?int $ttl = null): bool
    {
        $ttl = $ttl ?? static::getDefaultTtl();
        $cacheItems = [];

        foreach ($items as $identifier => $data) {
            if (!$this->validateData($data)) {
                $this->logError('Invalid data for caching', [
                    'identifier' => $identifier,
                    'type' => gettype($data),
                ]);
                continue;
            }

            $cacheKey = $this->buildCacheKey($identifier, $context);
            $cacheItems[$cacheKey] = $data;
            $this->cachedData[$cacheKey] = $data;
        }

        if (empty($cacheItems)) {
            return false;
        }

        try {
            $success = $this->cache->setMultiple($cacheItems, $ttl);

            if ($success) {
                $this->logDebug('Multiple items cached', [
                    'count' => count($cacheItems),
                    'ttl' => $ttl,
                ]);
            }

            return $success;
        } catch (Exception $e) {
            $this->logError('Error writing multiple to cache', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function delete(string $identifier, array $context = []): bool
    {
        $cacheKey = $this->buildCacheKey($identifier, $context);
        unset($this->cachedData[$cacheKey]);

        try {
            return $this->cache->delete($cacheKey);
        } catch (Exception $e) {
            $this->logError('Error deleting cache', [
                'key' => $cacheKey,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function deletePattern(string $pattern, array $context = []): bool
    {
        $fullPattern = $this->buildCacheKey($pattern, $context);

        // Clear memory cache
        foreach (array_keys($this->cachedData) as $key) {
            if (fnmatch($fullPattern, $key)) {
                unset($this->cachedData[$key]);
            }
        }

        try {
            return $this->cache->deletePattern($fullPattern);
        } catch (Exception $e) {
            $this->logError('Error deleting pattern', [
                'pattern' => $fullPattern,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function clear(): bool
    {
        $this->cachedData = [];
        $this->cacheHits = [];
        $this->cacheMisses = [];

        try {
            return $this->cache->clear();
        } catch (Exception $e) {
            $this->logError('Error clearing cache', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function getStats(): array
    {
        $total = count($this->cacheHits) + count($this->cacheMisses);

        return [
            'hits' => count($this->cacheHits),
            'misses' => count($this->cacheMisses),
            'total' => $total,
            'hit_rate' => $total > 0 ? round((count($this->cacheHits) / $total) * 100, 2) : 0,
            'memory_items' => count($this->cachedData),
        ];
    }

    // ─── Abstract Methods (Concrete classes must implement) ───

    abstract protected static function getCachePrefix(): string;

    abstract protected static function getDefaultTtl(): int;

    abstract protected function validateData(mixed $data): bool;

    private function buildCacheKey(string $identifier, array $context = []): string
    {
        $normalized = preg_replace('/[^a-zA-Z0-9]/', '_', $identifier);
        $normalized = preg_replace('/_+/', '_', $normalized);
        $normalized = trim($normalized, '_');

        $contextHash = $this->hashContext($context);

        return sprintf('%s_%s_%s', static::getCachePrefix(), $normalized, $contextHash);
    }

    private function hashContext(array $context): string
    {
        if (empty($context)) {
            return 'default';
        }

        ksort($context);
        return substr(md5(json_encode($context)), 0, 8);
    }

    private function logDebug(string $message, array $context = []): void
    {
        $this->logger?->debug('[' . static::class . '] ' . $message, $context);
    }

    private function logError(string $message, array $context = []): void
    {
        $this->logger?->error('[' . static::class . '] ' . $message, $context);
    }
}
