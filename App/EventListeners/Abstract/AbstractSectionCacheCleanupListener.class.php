<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

abstract class AbstractSectionCacheCleanupListener implements EventListenerInterface
{
    use BlockTypeTrait;
    use ResolveOperationTrait;

    protected ?BlockType $blockType = null;

    public function __construct(
        protected ?LoggerInterface $logger = null,
    ) {
    }

    public function handle(EventInterface $event): ?object
    {
        $payload = $event->getParams();
        $operation = $this->resolveOperation($payload);

        $this->blockType = $this->resolveBlockType($event);

        match ($operation) {
            SqlStatement::INSERT->value => $this->handleInsert($event),
            SqlStatement::UPDATE->value => $this->handleUpdate($event),
            SqlStatement::DELETE->value => $this->handleDelete($event),
        };

        return null;
    }

    protected function handleInsert(EventInterface $event): void
    {
        $entityId = $event->getData()->getEntityId();

        if (!$entityId) {
            return;
        }

        $this->getCacheManager()->invalidateAllPages($this->getServiceClass());

        $this->logger?->info('Entity created, cache cleaned', [
            'entity_type' => $this->getEntityType(),
            'entity_id' => $entityId,
            'page' => $this->getPageTarget($event->getParams()),
        ]);
    }

    protected function handleUpdate(EventInterface $event): void
    {
        $entityId = $event->getData()->getEntityId();
        $pageTarget = $this->getPageTarget($event->getParams());
        $oldEntity = $event->getData()->getModelData()['old_entity_snapshot'] ?? null;

        if (!$oldEntity || !$entityId) {
            return;
        }

        // NOTE: We deliberately do NOT check `wasSkipped()` here.
        //
        // `wasSkipped()` only reflects whether the *main* entity's own columns
        // were unchanged. Related entities (movements, receipt, images, …) are
        // persisted by sibling listeners and may have changed even when the
        // main entity was skipped. Since this listener runs inside the same
        // transaction and cannot know whether the aggregate was written, the
        // only safe choice is to always invalidate on update.
        //
        // The cost is one extra cache miss per update; the alternative is
        // serving stale aggregate data for up to the entity TTL.
        $this->invalidateEntityAndPage($oldEntity, $pageTarget);

        $this->logger?->info('Entity updated, cache cleaned', [
            'entity_type' => $this->getEntityType(),
            'entity_id' => $entityId,
            'page' => $pageTarget,
        ]);
    }

    protected function handleDelete(EventInterface $event): void
    {
        $oldEntity = $event->getObject();

        if (!$oldEntity) {
            return;
        }

        $entityId = (int) $oldEntity->getEntityPrimarykeyValue();
        $pageTarget = $event->getData()->getPageTarget();

        $this->invalidateEntityAndPage($oldEntity, $pageTarget);

        $this->logger?->info('Entity deleted, cache cleaned', [
            'entity_type' => $this->getEntityType(),
            'entity_id' => $entityId,
            'page' => $pageTarget,
        ]);
    }

    protected function invalidateEntityAndPage(Entity $entity, ?string $pageTarget): void
    {
        $cacheManager = $this->getCacheManager();
        $serviceClass = $this->getServiceClass();

        $cacheManager->invalidateEntity($entity);

        if ($pageTarget !== null) {
            $cacheManager->invalidatePage($pageTarget, $serviceClass);
        } else {
            $cacheManager->invalidateAllPages($serviceClass);
        }
    }

    protected function getPageTarget(array $payload): ?string
    {
        return $payload['form_data']['page_target'] ?? null;
    }

    abstract protected function getCacheManager(): EntityCaching;

    abstract protected function getServiceClass(): string;

    abstract protected function getEntityType(): string;
}