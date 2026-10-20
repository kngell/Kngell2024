<?php

declare(strict_types=1);

class OrdersSaveService extends AbstractSaveService
{
    public function __construct(
        private OrdersModel $model,
    ) {
    }

    #[Override]
    public function buildSaveEvent(EventDataDTO $eventData): AbstractEvent
    {
        return new OrdersEvent($eventData);
    }

    public function getEditUrl(int $entityId): string
    {
        return "/admin/orders-page/{$entityId}/edit";
    }

    public function getValidationRules(): string
    {
        return 'ordersRules';
    }

    public function getModel(): Model
    {
        return $this->model;
    }

    public function getEntityName(): string
    {
        return Orders::class;
    }

    public function getEventClass(): string
    {
        return OrdersEvent::class;
    }

    public function processFilePaths(array $formData, FileUploadCompositeInterface $uploadService): array
    {
        return [];
    }

    public function buildEventData(
        array $formData,
        array $filePaths,
        string $operationType,
        int $entityId,
        bool $wasSkipped,
        array $modelData = [],
    ): array {
        return [
            'order_id' => $entityId,
            'operation' => $operationType,
            'was_skipped' => $wasSkipped,
            'form_data' => $formData,
            'media' => $filePaths,
            'model_data' => $modelData,
            'context' => [
                'is_new' => ($operationType === 'insert'),
                'status' => $formData['order_status'] ?? null,
            ],
        ];
    }

    public function getRedirectUrl(?int $entityId = null, string $operationType = ''): string
    {
        if (($operationType === SqlStatement::INSERT->value || $operationType === SqlStatement::UPDATE->value) && $entityId) {
            return "/admin/orders-page/{$entityId}/edit";
        }

        return '/admin/orders-list/index';
    }

    public function getSuccessMessage(string $operationType, bool $wasSkipped): string
    {
        return match($operationType) {
            'insert' => 'Order has been created successfully',
            'update' => !$wasSkipped
                ? 'Order has been updated successfully'
                : 'No changes were made to the Order',
            'delete' => 'Order has been deleted successfully',
            default => 'Order operation completed',
        };
    }

    public function getEntityIdFromForm(array $formData): ?int
    {
        return isset($formData['id']) ? (int) $formData['id'] : null;
    }

    public function getAddUrl(): string
    {
        return '/admin/orders-page/add';
    }
}