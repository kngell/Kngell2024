<?php

declare(strict_types=1);

final class OrderQueryService
{
    public function __construct(
        private OrdersModel $model,
        private OrderStatusHistoryModel $historyModel,
    ) {
    }

    public function findById(int $orderId): ?Orders
    {
        $result = $this->model->getById($orderId);
        return $result->exists() ? $result->asClass() : null;
    }

    public function findByNumber(string $orderNumber): ?Orders
    {
        $result = $this->model->one(['order_number' => $orderNumber]);
        return $result->exists() ? $result->asClass() : null;
    }

    public function findByUser(int $userId, array $options = []): array
    {
        $query = ['user_id' => $userId];

        if (isset($options['status'])) {
            $query['order_status'] = $options['status'];
        }

        if (isset($options['order_by'])) {
            $query['order by'] = $options['order_by'];
        }

        if (isset($options['limit'])) {
            $query['limit'] = $options['limit'];
        }

        $result = $this->model->all($query);
        return $result->exists() ? $result->asArray() : [];
    }

    public function getOrderHistory(int $orderId): array
    {
        $result = $this->historyModel->all(
            [
                'order_id' => $orderId,
                'order_by' => 'created_at ASC',
            ],
        );
        return $result->exists() ? $result->asArray() : [];
    }

    public function exists(int $orderId): bool
    {
        return $this->model->exists(['id' => $orderId]);
    }

    public function existsByNumber(string $orderNumber): bool
    {
        return $this->model->exists(['order_number' => $orderNumber]);
    }
}