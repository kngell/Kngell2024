<?php

declare(strict_types=1);

final class OrderStatusManager
{
    private const array VALID_TRANSITIONS = [
        OrderStatus::DRAFT->value => [
            OrderStatus::PENDING->value,
            OrderStatus::CANCELLED->value,
        ],
        OrderStatus::PENDING->value => [
            OrderStatus::PAID->value,
            OrderStatus::FAILED->value,
            OrderStatus::CANCELLED->value,
        ],
        OrderStatus::PAID->value => [
            OrderStatus::REFUNDED->value,
            OrderStatus::DISPUTED->value,
        ],
        OrderStatus::FAILED->value => [
            OrderStatus::PENDING->value,
            OrderStatus::CANCELLED->value,
        ],
        OrderStatus::REFUNDED->value => [],
        OrderStatus::DISPUTED->value => [
            OrderStatus::REFUNDED->value,
        ],
        OrderStatus::CANCELLED->value => [],
    ];

    public function __construct(
    ) {
    }

    public function buildStatusUpdateData(Orders $order, OrderStatus $newStatus): array
    {
        $oldStatus = $order->getOrderStatus();

        // Business rule: Valid transition
        if (!$this->canTransition($order, $newStatus)) {
            throw new OrdersBusinessException(
                sprintf('Cannot transition from %s to %s', $oldStatus->value, $newStatus->value),
            );
        }

        $updateData = [
            'id' => $order->getId(),
            'order_status' => $newStatus->value,
        ];

        // Business rule: Status-specific fields
        return $this->addStatusSpecificFields($updateData, $newStatus);
    }

    public function canTransition(Orders $order, OrderStatus $newStatus): bool
    {
        $currentStatus = $order->getOrderStatus()->value;

        if (!isset(self::VALID_TRANSITIONS[$currentStatus])) {
            return false;
        }

        return in_array($newStatus->value, self::VALID_TRANSITIONS[$currentStatus], true);
    }

    public function getValidTransitions(Orders $order): array
    {
        $currentStatus = $order->getOrderStatus()->value;

        if (!isset(self::VALID_TRANSITIONS[$currentStatus])) {
            return [];
        }

        return array_map(
            fn (string $status) => OrderStatus::from($status),
            self::VALID_TRANSITIONS[$currentStatus],
        );
    }

    private function addStatusSpecificFields(array $data, OrderStatus $status): array
    {
        return match ($status) {
            OrderStatus::PAID => array_merge($data, ['paid_at' => date('Y-m-d H:i:s')]),
            OrderStatus::FAILED => array_merge($data, ['failed_at' => date('Y-m-d H:i:s')]),
            OrderStatus::CANCELLED => array_merge($data, ['cancelled_at' => date('Y-m-d H:i:s')]),
            OrderStatus::REFUNDED => array_merge($data, ['refunded_at' => date('Y-m-d H:i:s')]),
            default => $data,
        };
    }
}