<?php

declare(strict_types=1);
final readonly class EntityMeta
{
    /**
     * @param array<string, array<int, array{callback: string, priority: int}>>|null $listeners
     *   Map of eventName => list of {callback, priority} entries, merged from the
     *   per-entity YAML `listeners:` block.
     */
    public function __construct(
        public EntityKey $key,
        public string $entityClass,
        public string $plural,
        public string $displayName,
        public string $basePath,
        public ?EntityCacheConfig $cache,
        public ?EntityCrudConfig $crud,
        public ?EntityFormMeta $form,
        public ?EntityTableMeta $table,
        public ?EntityAdapterMeta $adapter,
        public ?array $listeners = null,
    ) {
    }
}