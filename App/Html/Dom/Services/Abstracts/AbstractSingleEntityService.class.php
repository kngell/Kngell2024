<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @template T of Entity
 */
abstract class AbstractSingleEntityService implements SingleEntityServiceInterface
{
    public function __construct(
        protected readonly EntityCaching $cache,
        protected ?LoggerInterface $logger = null,
    ) {
    }

    #[Override]
    public function get(?string $locator = null): EntityResponseInterface
    {
        $locator ??= 'index';

        try {
            $entity = $this->cache->getEntityForPage(
                $locator,
                static::class,
                fn ($l) => $this->fetchEntityFromDb($l),
                fn ($id) => $this->fetchEntityByIdFromDb($id),
            );
        } catch (Exception $e) {
            $this->logError('Failed to fetch entity', [
                'service' => static::class,
                'locator' => $locator,
                'error' => $e->getMessage(),
            ]);
            return $this->getDefaultResponse();
        }

        return $entity !== null
            ? $this->createResponse($entity)
            : $this->getDefaultResponse();
    }

    abstract public function getDefaultResponse(): EntityResponseInterface;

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
     * @return T|null
     */
    abstract protected function fetchEntityFromDb(string $locator): ?Entity;

    /**
     * @return T|null
     */
    abstract protected function fetchEntityByIdFromDb(string $id): ?Entity;

    /**
     * @param T $entity
     */
    abstract protected function createResponse(Entity $entity): EntityResponseInterface;

    protected function warmupIdentifier(string $identifier): int
    {
        $entity = $this->fetchEntityFromDb($identifier);
        if ($entity === null) {
            return 0;
        }

        $this->cache->getEntityForPage(
            $identifier,
            static::class,
            fn ($l) => $entity,
            fn ($id) => $this->fetchEntityByIdFromDb($id),
        );

        return 1;
    }

    protected function logDebug(string $message, array $context = []): void
    {
        $this->logger?->debug($message, $context);
    }

    protected function logError(string $message, array $context = []): void
    {
        $this->logger?->error($message, $context);
    }

    protected function extractIdFromPage(string $page): ?int
    {
        if (ctype_digit($page)) {
            return (int) $page;
        }

        if (preg_match('/:(\d+)$/', $page, $m) === 1) {
            return (int) $m[1];
        }

        return null;
    }
}