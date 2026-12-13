<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @template T of Entity
 */
abstract class AbstractCollectionEntityService implements CollectionEntityServiceInterface
{
    public function __construct(
        protected readonly EntityCaching $cache,
        protected ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @return EntityResponseInterface[]
     */
    #[Override]
    public function get(?string $locator = null): array
    {
        $locator ??= 'index';

        try {
            $entities = $this->cache->getEntitiesForPage(
                $locator,
                static::class,
                fn ($l) => $this->fetchEntitiesFromDbForPage($l),
                fn ($ids) => $this->fetchEntitiesFromDbByIds($ids),
            );
        } catch (Exception $e) {
            $this->logError('Failed to fetch entities', [
                'service' => static::class,
                'locator' => $locator,
                'error' => $e->getMessage(),
            ]);
            return $this->getDefaultResponse();
        }

        return !empty($entities)
            ? $this->buildResponses($entities)
            : $this->getDefaultResponse();
    }

    /**
     * @return EntityResponseInterface[]
     */
    abstract public function getDefaultResponse(): array;

    #[Override]
    public function clearAllCaches(): bool
    {
        return $this->cache->invalidateAllPages(static::class);
    }

    #[Override]
    public function getCacheStats(): array
    {
        return $this->cache->getStatistics(static::class);
    }

    #[Override]
    public function warmupCache(array $identifiers): int
    {
        $warmed = 0;
        foreach ($identifiers as $identifier) {
            $warmed += $this->warmupIdentifier($identifier);
        }
        return $warmed;
    }

    /**
     * @return T[]
     */
    abstract protected function fetchEntitiesFromDbForPage(string $locator): array;

    /**
     * @param array<int> $ids
     *
     * @return T[]
     */
    abstract protected function fetchEntitiesFromDbByIds(array $ids): array;

    /**
     * @param T[] $entities
     *
     * @return EntityResponseInterface[]
     */
    abstract protected function buildResponses(array $entities): array;

    protected function warmupIdentifier(string $identifier): int
    {
        $entities = $this->fetchEntitiesFromDbForPage($identifier);
        if (empty($entities)) {
            return 0;
        }

        $this->cache->getEntitiesForPage(
            $identifier,
            static::class,
            fn ($l) => $entities,
            fn ($ids) => $this->fetchEntitiesFromDbByIds($ids),
        );

        return count($entities);
    }

    protected function logDebug(string $message, array $context = []): void
    {
        $this->logger?->debug($message, $context);
    }

    protected function logError(string $message, array $context = []): void
    {
        $this->logger?->error($message, $context);
    }
}