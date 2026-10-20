<?php

declare(strict_types=1);

final class CategoryDeleteService extends AbstractDeleteService
{
    public function __construct(
        private readonly CategoryModel $model,
    ) {
    }

    #[Override]
    public function getEntityKeyfield(): ?string
    {
        return $this->model->getEntityKeyfield();
    }

    #[Override]
    public function findRecord(array $id): ?Category
    {
        return $this->model->getById($id['value'])?->asClass();
    }

    #[Override]
    public function getLabel(): string
    {
        return DeletionLabel::CATEGORY->value;
    }

    #[Override]
    public function getEventName(): string
    {
        return 'category.deleted';
    }

    #[Override]
    public function resolveDisplayName(Entity $record): ?string
    {
        if (!$record instanceof Category) {
            return null;
        }
        return $record->getName();
    }

    #[Override]
    public function performDelete(Entity $entity, string $deleteOption): QueryResult
    {
        if (!$entity instanceof Category) {
            throw new InvalidArgumentException('Expected Category entity');
        }
        return $this->model->deleteWithOptions([
            'key' => $entity->getEntityKeyField(),
            'value' => $entity->getEntityPrimarykeyValue(),
        ], $deleteOption);
    }

    #[Override]
    public function getEntityManager(): mixed
    {
        return $this->model->getEntityManager();
    }

    #[Override]
    public function clearModelState(): void
    {
        $this->model->clearState();
    }

    #[Override]
    public function buildDeletionEvent(EventDataDTO $dto): AbstractEvent
    {
        return new CategoryEvent($dto);
    }

    #[Override]
    protected function buildEventData(Entity $record): array
    {
        if (!$record instanceof Category) {
            return parent::buildEventData($record);
        }

        return [
            'cat_id' => $record->getEntityPrimarykeyValue(),
            'public_id' => $record->getPublicId(),
            'name' => $record->getName(),
            'created_at' => $record->getCreatedAt(),
            'updated_at' => $record->getUpdatedAt(),
            'is_active' => $record->getIsActive(),
        ];
    }

    #[Override]
    protected function collectWarnings(Entity $record): array
    {
        $warnings = parent::collectWarnings($record);

        if (!$record instanceof Category) {
            return $warnings;
        }

        if ($record->getIsActive()) {
            $warnings[] = 'This category is currently active.';
        }

        return $warnings;
    }
}