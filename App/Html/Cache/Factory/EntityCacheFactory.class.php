<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

final class EntityCacheFactory
{
    public function __construct(
        private readonly EntityMetaRegistry $entityMeta,
        private readonly EntityDataSerializerInterface $entityDataSerializer,
        private readonly EntityCacheKeyGeneratorInterface $cacheKeyGenerator,
        private readonly SmartSerializerInterface $serializer,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function create(
        EntityKey $key,
        ?string $subFolderOverride = null,
        ?string $entityClassOverride = null,
    ): EntityCaching {
        $meta = $this->entityMeta->get($key);
        $cache = $meta->cache;

        $cacheInstance = (new CacheManager(
            serializer:    $this->serializer,
            baseCachePath: DS . 'storage' . DS . 'cache' . DS,
            cacheFolder:   $cache->folder,
        ))->createCache($subFolderOverride ?? $cache->subFolder);

        $entityCache = new EntityCachingService(
            cache:                $cacheInstance,
            entityDataSerializer: $this->entityDataSerializer,
            cacheKeyGenerator:    $this->cacheKeyGenerator,
        );

        $cacheManager = new EntityCacheManager(
            entityCache:  $entityCache,
            keyGenerator: $this->cacheKeyGenerator,
            entityClass:  $entityClassOverride ?? $meta->entityClass,   // ← from EntityMeta
            logger:       $this->logger,
        );

        return new EntityCaching(
            $cacheInstance,
            $cacheManager,
            $cache->pageTtl,
            $cache->entityTtl,
            $this->logger,
        );
    }
}