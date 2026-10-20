<?php

declare(strict_types=1);

/**
 * Resolves the current entity from the request and exposes it as:
 *   - $currentEntityKey: ?EntityKey
 *   - $currentMeta: ?EntityMeta
 *
 * Requires the consuming controller to provide:
 *   - @property Request $request
 *   - @property EntityMetaRegistry $metaRegistry
 *
 * Resolution order:
 *   1. Route parameter {entity}      ← primary
 *   2. Query/body parameter "entity" ← explicit override (rare)
 */
trait ResolvesEntityContextTrait
{
    protected ?EntityMeta $currentMeta = null;
    protected ?EntityKey $currentEntityKey = null;

    protected function autoDetectAndSetEntity(): void
    {
        if ($this->currentMeta !== null) {
            return;
        }

        $entity = $this->resolveEntityFromRoute()
            ?? $this->request->get('entity');

        if ($entity !== null) {
            $this->setEntity($entity);
        }
    }

    protected function setEntity(string $entityKey): void
    {
        if (str_contains($entityKey, '-')) {
            $entityKey = StringUtils::studlyCaps($entityKey);
            $entityKey = StringUtils::camelCaseToSnakeCase($entityKey);
        }

        $key = EntityKey::tryFrom($entityKey)
            ?? throw new RuntimeException("Unknown entity key: {$entityKey}");

        $this->currentEntityKey = $key;
        $this->currentMeta = $this->metaRegistry->get($key);

        $this->onEntityResolved();
    }

    protected function onEntityResolved(): void
    {
    }

    protected function ensureConfigLoaded(): void
    {
        if ($this->currentMeta === null || $this->currentEntityKey === null) {
            throw new RuntimeException(
                'Entity not set. Ensure the route provides {entity}.',
            );
        }
    }

    private function resolveEntityFromRoute(): ?string
    {
        try {
            $route = $this->app->has('current.route')
                ? $this->app->get('current.route')
                : null;

            return $route?->getRouteParams()['entity'] ?? null;
        } catch (Throwable) {
            return null;
        }
    }
}