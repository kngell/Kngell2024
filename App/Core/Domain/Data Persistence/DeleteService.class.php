<?php

declare(strict_types=1);
final class DeleteService extends AbstractDeleteService
{
    public function __construct(
        private readonly EntityKey $key,
        private readonly EntityCrudConfig $config,
        private readonly EntityMeta $meta,
        private readonly Model $model,
    ) {
    }

    #[Override]
    public function getEntityKeyfield(): ?string
    {
        return $this->model->getEntityKeyfield();
    }

    #[Override]
    public function findRecord(array $id): ?Entity
    {
        return $this->model->getById($id['value'])?->asClass();
    }

    #[Override]
    public function getLabel(): string
    {
        return $this->meta->displayName;
    }

    #[Override]
    public function getEventName(): string
    {
        return $this->key->value . '.deleted';
    }

    #[Override]
    public function resolveDisplayName(Entity $record): ?string
    {
        if (method_exists($record, 'getName')) {
            return $record->getName();
        }
        if (method_exists($record, 'getTitle')) {
            return $record->getTitle();
        }
        if (method_exists($record, 'getDisplayName')) {
            return $record->getDisplayName();
        }
        return null;
    }

    #[Override]
    public function performDelete(Entity $entity, string $deleteOption): QueryResult
    {
        return $this->model->deleteWithOptions([
            'key' => $this->getEntityKeyfield() ?? 'id',
            'value' => $entity->getEntityPrimarykeyValue(),
        ], $deleteOption);
    }

    #[Override]
    public function getEntityManager(): mixed
    {
        return method_exists($this->model, 'getEntityManager')
            ? $this->model->getEntityManager()
            : null;
    }

    #[Override]
    public function clearModelState(): void
    {
        if (method_exists($this->model, 'clearState')) {
            $this->model->clearState();
        }
    }

    #[Override]
    public function buildDeletionEvent(EventDataDTO $dto): AbstractEvent
    {
        $eventClass = $this->config->eventClass
            ?? throw new RuntimeException(sprintf(
                'No eventClass configured for %s',
                $this->key->name,
            ));

        return new $eventClass($dto);
    }

    #[Override]
    protected function buildEventData(Entity $record): array
    {
        $data = parent::buildEventData($record);

        $data['entity_key'] = $this->key->value;
        $data['entity_display_name'] = $this->meta->displayName;
        $data['display_name'] = $this->resolveDisplayName($record);

        if (method_exists($record, 'getPublicId')) {
            $data['public_id'] = $record->getPublicId();
        }
        if (method_exists($record, 'getCreatedAt')) {
            $data['created_at'] = $record->getCreatedAt();
        }
        if (method_exists($record, 'getUpdatedAt')) {
            $data['updated_at'] = $record->getUpdatedAt();
        }
        if (method_exists($record, 'getIsActive')) {
            $data['is_active'] = $record->getIsActive();
        }

        return $data;
    }

    #[Override]
    protected function collectWarnings(Entity $record): array
    {
        $warnings = parent::collectWarnings($record);

        if ($this->config->businessRules !== null) {
            $result = new DeletionValidatorResult();
            foreach ($this->config->businessRules as $rule) {
                $rule($record, $result);
            }
            $warnings = array_merge($warnings, $result->getWarnings());
        }

        return $warnings;
    }
}