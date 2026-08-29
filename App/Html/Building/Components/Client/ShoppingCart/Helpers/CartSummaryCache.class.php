<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

final class CartSummaryCache
{
    private const int DEFAULT_TTL = 300;
    private const string USER_NAMESPACE = 'user';
    private const string GUEST_NAMESPACE = 'guest';

    private DataCacheManager $cache;

    public function __construct(
        private readonly HtmlCacheFactory $cacheFactory,
        private readonly ?LoggerInterface $logger = null,
    ) {
        $this->cache = $cacheFactory->createCartSummaryCache();
    }

    public function getForUser(int|string $userId): ?CartSummaryDTO
    {
        $key = $this->buildKey(self::USER_NAMESPACE, (string) $userId);
        return $this->cache->get($key);
    }

    public function getForGuest(string $sessionId): ?CartSummaryDTO
    {
        $key = $this->buildKey(self::GUEST_NAMESPACE, $sessionId);
        return $this->cache->get($key);
    }

    public function setForUser(int|string $userId, CartSummaryDTO $summary, ?int $ttl = null): bool
    {
        $key = $this->buildKey(self::USER_NAMESPACE, (string) $userId);
        $ttl = $ttl ?? self::DEFAULT_TTL;
        return $this->cache->set($key, $summary, [], $ttl);
    }

    public function setForGuest(string $sessionId, CartSummaryDTO $summary, ?int $ttl = null): bool
    {
        $key = $this->buildKey(self::GUEST_NAMESPACE, $sessionId);
        $ttl = $ttl ?? self::DEFAULT_TTL;
        return $this->cache->set($key, $summary, [], $ttl);
    }

    public function clearForUser(int|string $userId): bool
    {
        $key = $this->buildKey(self::USER_NAMESPACE, (string) $userId);
        return $this->cache->delete($key);
    }

    public function clearForGuest(string $sessionId): bool
    {
        $key = $this->buildKey(self::GUEST_NAMESPACE, $sessionId);
        return $this->cache->delete($key);
    }

    public function clearAllForUser(int|string $userId): bool
    {
        $pattern = $this->buildPattern(self::USER_NAMESPACE, (string) $userId);
        return $this->cache->deletePattern($pattern);
    }

    public function clearOnCartChange(?int $userId, ?string $sessionId): void
    {
        if ($userId) {
            $this->clearAllForUser($userId);
        }

        if ($sessionId) {
            $this->clearForGuest($sessionId);
        }

        $this->logger?->debug('Cart summary cache cleared on cart change', [
            'user_id' => $userId,
            'session_id' => $sessionId,
        ]);
    }

    public function getStats(): array
    {
        return $this->cache->getStats();
    }

    private function buildKey(string $namespace, string $identifier): string
    {
        return "{$namespace}_{$identifier}";
    }

    private function buildPattern(string $namespace, string $identifier): string
    {
        return "{$namespace}_{$identifier}_*";
    }
}
