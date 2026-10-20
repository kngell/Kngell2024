<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

final class CreateOrderStatusHistoryListener implements EventListenerInterface
{
    public function __construct(
        private OrderStatusHistoryModel $historyModel,
        private LoggerInterface $logger,
    ) {
    }

    public function handle(EventInterface $event): ?object
    {
        $eventData = $event->getData();
        $orderId = $eventData->getEntityId();
        $operation = $eventData->getOperation() ?? 'insert';
        $formData = $eventData->getFormData() ?? [];
        $modelData = $eventData->getModelData() ?? [];

        // Only create history for inserts or status changes
        if (!$this->isRelevantEvent($operation, $formData, $modelData)) {
            return null;
        }

        try {
            $historyData = $this->buildHistoryData($eventData, $operation, $formData, $modelData);

            $result = $this->historyModel->save($historyData);

            if (!$result->isSuccess()) {
                $this->logger->warning('Failed to save order status history', [
                    'order_id' => $orderId,
                ]);
            }

            return $result;
        } catch (Exception $e) {
            $this->logger->error('Order history creation failed', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function isRelevantEvent(string $operation, array $formData, array $modelData): bool
    {
        // New order
        if ($operation === 'insert') {
            return true;
        }

        // Status change
        if (isset($formData['order_status'])) {
            return true;
        }

        // Check if status changed (update with old snapshot)
        if (isset($modelData['old_entity_snapshot'])) {
            $oldStatus = $modelData['old_entity_snapshot']->getOrderStatus()?->value;
            $newStatus = $formData['order_status'] ?? $formData['status'] ?? null;
            return $oldStatus !== $newStatus;
        }

        return false;
    }

    private function buildHistoryData(
        EventDataDTO $eventData,
        string $operation,
        array $formData,
        array $modelData,
    ): array {
        $orderId = $eventData->getEntityId();
        $newStatus = $this->getNewStatus($formData, $operation);
        $oldStatus = $this->getOldStatus($modelData);

        return [
            'order_id' => $orderId,
            'status_from' => $oldStatus?->value ?? null,
            'status_to' => $newStatus,
            'reason' => $this->getReason($formData, $operation),
            'changed_by_user_id' => $this->getUserId($formData),
            'changed_by_system' => $this->isSystemChange($formData),
            'metadata' => json_encode($this->buildMetadata($eventData, $formData)),
        ];
    }

    private function getNewStatus(array $formData, string $operation): string
    {
        if (isset($formData['order_status'])) {
            return $formData['order_status'];
        }

        if (isset($formData['status'])) {
            return $formData['status'];
        }

        // Default for new orders
        return $operation === 'insert' ? OrderStatus::DRAFT->value : OrderStatus::DRAFT->value;
    }

    private function getOldStatus(array $modelData): ?OrderStatus
    {
        if (isset($modelData['old_entity_snapshot'])) {
            return $modelData['old_entity_snapshot']->getOrderStatus();
        }
        return null;
    }

    private function getReason(array $formData, string $operation): string
    {
        if (isset($formData['status_reason']) && !empty($formData['status_reason'])) {
            return $formData['status_reason'];
        }

        return match($operation) {
            'insert' => 'Order created',
            'update' => 'Order updated',
            'delete' => 'Order deleted',
            default => 'Status changed',
        };
    }

    private function getUserId(array $formData): ?int
    {
        if (isset($formData['user_id'])) {
            return (int) $formData['user_id'];
        }

        if (isset($formData['changed_by_user_id'])) {
            return (int) $formData['changed_by_user_id'];
        }

        return null;
    }

    private function isSystemChange(array $formData): bool
    {
        if (isset($formData['changed_by_system'])) {
            return (bool) $formData['changed_by_system'];
        }

        // If no user ID, it's a system change
        return $this->getUserId($formData) === null;
    }

    private function buildMetadata(EventDataDTO $eventData, array $formData): array
    {
        $metadata = [
            'operation' => $eventData->getOperation() ?? 'unknown',
            'timestamp' => date('Y-m-d H:i:s'),
        ];

        // Add IP if available
        if (isset($formData['ip_address'])) {
            $metadata['ip_address'] = $formData['ip_address'];
        }

        // Add source if available
        if (isset($formData['source'])) {
            $metadata['source'] = $formData['source'];
        }

        return $metadata;
    }
}