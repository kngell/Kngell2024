<?php

declare(strict_types=1);

final class WarehouseDeleteService extends AbstractDeleteService
{
    public function __construct(
        private readonly WarehouseModel $model,
    ) {
    }

    public function getEntityKeyfield(): ?string
    {
        return $this->model->getEntityKeyfield();
    }

    public function findRecord(array $id): ?Warehouse
    {
        return $this->model->getById($id['value'])?->asClass();
    }

    public function getLabel(): string
    {
        return DeletionLabel::WAREHOUSE->value;
    }

    public function getEventName(): string
    {
        return 'warehouse.deleted';
    }

    /**
     * @param Warehouse $record
     *
     * @return string
     */
    public function resolveDisplayName(Entity $record): string
    {
        return $record->getName();
    }

    /**
     * @param Warehouse $entity
     * @param string $deleteOption
     *
     * @return QueryResult
     */
    public function performDelete(Entity $entity, string $deleteOption): QueryResult
    {
        return $this->model->deleteWithOptions([
            'key' => $entity->getEntityKeyField(),
            'value' => $entity->getEntityPrimarykeyValue(),
        ], $deleteOption);
    }

    public function getEntityManager(): mixed
    {
        return $this->model->getEntityManager();
    }

    public function clearModelState(): void
    {
        $this->model->clearState();
    }

    public function buildDeletionEvent(
        EventDataDTO $dto,
    ): AbstractEvent {
        return new WarehouseEvent($dto);
    }

    /** @param Warehouse $record */
    protected function buildEventData(Entity $record): array
    {
        return [
            'id' => $record->getEntityPrimarykeyValue(),
            'public_id' => null,
            'name' => $record->getName(),
            'created_at' => $record->getCreatedAt(),
            'updated_at' => $record->getUpdatedAt(),
            'is_active' => $record->getIsActive(),
        ];
    }
}