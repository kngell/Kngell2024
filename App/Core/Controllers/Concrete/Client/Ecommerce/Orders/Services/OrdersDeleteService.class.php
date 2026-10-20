<?php

declare(strict_types=1);

final class OrdersDeleteService extends AbstractDeleteService
{
    public function __construct(
        private readonly OrdersModel $model,
    ) {
    }

    public function getEntityKeyfield(): ?string
    {
        return $this->model->getEntityKeyfield();
    }

    public function findRecord(array $id): ?Orders
    {
        return $this->model->getById($id['value'])?->asClass();
    }

    public function getLabel(): string
    {
        return DeletionLabel::ORDERS->value;
    }

    public function getEventName(): string
    {
        return 'orders.deleted';
    }

    /**
     * @param Orders $record
     *
     * @return string
     */
    public function resolveDisplayName(Entity $record): string
    {
        return $record->getOrderNumber();
    }

    public function performDelete(Entity $entity, string $deleteOption): QueryResult
    {
        /* @var Orders $entity */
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

    /**
     * @param Orders $record
     *
     * @return array
     */
    protected function buildEventData(Entity $record): array
    {
        return [
            'order_id' => $record->getId(),
            'order_number' => $record->getOrderNumber(),
            'user_id' => $record->getUserId(),
            'total_amount' => $record->getTotalAmount()->getAmount(),
            'status' => $record->getOrderStatus()->value,
            'created_at' => $record->getCreatedAt(),
        ];
    }

    public function buildDeletionEvent(EventDataDTO $dto): AbstractEvent
    {
        return new OrdersEvent($dto);
    }
}