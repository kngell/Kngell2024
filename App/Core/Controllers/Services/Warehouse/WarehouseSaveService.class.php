<?php

declare(strict_types=1);
class WarehouseSaveService extends AbstractSaveService
{
    public function __construct(
        private WarehouseModel $warehouseModel,
    ) {
    }

    #[Override]
    public function buildSaveEvent(EventDataDTO $eventData): AbstractEvent
    {
        return new WarehouseEvent($eventData);
    }

    public function getEditUrl(int $entityId): string
    {
        return "/admin/warehouse-page/{$entityId}/edit";
    }

    public function getValidationRules(): string
    {
        return 'warehouseRules';
    }

    public function getModel(): Model
    {
        return $this->warehouseModel;
    }

    public function getEntityName(): string
    {
        return Warehouse::class;
    }

    public function getEventClass(): string
    {
        return WarehouseEvent::class;
    }

    public function processFilePaths(array $formData, FileUploadCompositeInterface $uploadService): array
    {
        return [
            'image_url' => $uploadService->getFilePath('image_url'),
        ];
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
            'entity_id' => $entityId,
            'operation' => $operationType,
            'was_skipped' => $wasSkipped,
            'form_data' => $formData,
            'media' => $filePaths,
            'model_data' => $modelData,
            'context' => [
                'is_new' => ($operationType === 'insert'),
                'parent_id' => $formData['parent_id'] ?? null,
                'level' => $formData['level'] ?? 0,
            ],
        ];
    }

    public function getRedirectUrl(?int $entityId = null, string $operationType = ''): string
    {
        if (($operationType === SqlStatement::INSERT->value || $operationType === SqlStatement::UPDATE->value) && $entityId) {
            return "/admin/warehouse-page/{$entityId}/edit";
        }

        return '/admin/warehouse-list/index';
    }

    public function getSuccessMessage(string $operationType, bool $wasSkipped): string
    {
        return match($operationType) {
            'insert' => 'Warehouse has been created successfully',
            'update' => !$wasSkipped
                ? 'Warehouse has been updated successfully'
                : 'No changes were made to the warehouse',
            'delete' => 'Warehouse has been deleted successfully',
            default => 'Warehouse operation completed',
        };
    }

    public function getEntityIdFromForm(array $formData): ?int
    {
        return isset($formData['warehouse_id']) ? (int) $formData['warehouse_id'] : null;
    }

    public function updateOrderIndex(array $warehouseOrder): bool
    {
        foreach ($warehouseOrder as $index => $warehouseId) {
            $result = $this->warehouseModel->update($warehouseId, ['order_index' => $index]);

            if (!$result->isSuccess()) {
                return false;
            }
        }

        return true;
    }

    public function toggleActive(int $warehouseId, bool $isActive): bool
    {
        $result = $this->warehouseModel->update($warehouseId, ['is_active' => $isActive]);
        return $result->isSuccess();
    }

    public function getAddUrl(): string
    {
        return '/admin/warehouse-page/add';
    }
}