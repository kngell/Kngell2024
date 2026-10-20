<?php

declare(strict_types=1);

final class StockEventDeleteService extends AbstractDeleteService
{
    public function __construct(
        private readonly StockEventModel $model,
    ) {
    }

    public function getEntityKeyfield(): ?string
    {
        return $this->model->getEntityKeyfield();
    }

    public function findRecord(array $id): ?StockEvent
    {
        return $this->model->getById($id['value'])?->asClass();
    }

    public function getLabel(): string
    {
        return DeletionLabel::STOCK_EVENT->value;
    }

    public function getEventName(): string
    {
        return 'stock_event.deleted';
    }

    public function resolveDisplayName(Entity $record): string
    {
        if ($record instanceof StockEvent && method_exists($record, 'getReferenceNumber')) {
            return (string) $record->getReferenceNumber();
        }
        return (string) $record->getEntityPrimarykeyValue();
    }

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
        return new StockEventEvent($dto);
    }

    protected function buildEventData(Entity $record): array
    {
        return [
            'id' => $record->getEntityPrimarykeyValue(),
            'public_id' => null,
            'name' => $this->resolveDisplayName($record),
            'created_at' => method_exists($record, 'getCreatedAt') ? $record->getCreatedAt() : null,
            'updated_at' => method_exists($record, 'getUpdatedAt') ? $record->getUpdatedAt() : null,
            'is_active' => method_exists($record, 'getIsActive') ? $record->getIsActive() : true,
        ];
    }
}
