<?php

declare(strict_types=1);

final class InventoryQueryService
{
    public function __construct(
        private StockLevelModel $stockLevelModel,
        private InventoryReservationModel $reservationModel,
        private StockMovementModel $movementModel,
        private WarehouseModel $warehouseModel,
    ) {
    }

    public function getStockLevel(int $productId, ?int $variantId, ?int $warehouseId = null): ?StockLevel
    {
        $conditions = [
            'product_id' => $productId,
            'variant_id' => $variantId,
        ];

        if ($warehouseId !== null) {
            $conditions['warehouse_id'] = $warehouseId;
        }

        $result = $this->stockLevelModel->one($conditions);

        if (!$result->exists()) {
            return null;
        }

        return StockLevel::fromArray($result->asArray());
    }

    public function getOrCreateStockLevel(int $productId, ?int $variantId, ?int $warehouseId = null): ?StockLevel
    {
        $warehouseId = $warehouseId ?? $this->getDefaultWarehouseId();

        $stockLevel = $this->getStockLevel($productId, $variantId, $warehouseId);

        if ($stockLevel !== null) {
            return $stockLevel;
        }

        // Create new stock level
        $data = [
            'product_id' => $productId,
            'variant_id' => $variantId,
            'warehouse_id' => $warehouseId,
            'quantity' => 0,
            'reserved_quantity' => 0,
            'available_quantity' => 0,
            'status' => 'out_of_stock',
        ];

        // Save via persistence
        // This would call the persistence service
        return $this->createStockLevel($data);
    }

    public function getStockLevelById(int $stockLevelId): ?StockLevel
    {
        $result = $this->stockLevelModel->find($stockLevelId);

        if (!$result->exists()) {
            return null;
        }

        return StockLevel::fromArray($result->asArray());
    }

    public function getMovements(int $productId, ?int $variantId = null, array $options = []): array
    {
        $conditions = ['product_id' => $productId];

        if ($variantId !== null) {
            $conditions['variant_id'] = $variantId;
        }

        if (isset($options['limit'])) {
            $conditions['limit'] = $options['limit'];
        }

        if (isset($options['order_by'])) {
            $conditions['order_by'] = $options['order_by'];
        }

        $result = $this->movementModel->all($conditions);

        if (!$result->exists()) {
            return [];
        }

        return $result->asArray();
    }

    public function getLowStockProducts(int $threshold = 10): array
    {
        $result = $this->stockLevelModel->all([
            'available_quantity' => ['<=', $threshold],
            'status' => ['!=', 'out_of_stock'],
            'order_by' => ['available_quantity' => 'ASC'],
        ]);

        if (!$result->exists()) {
            return [];
        }

        return $result->asArray();
    }

    public function getOrderReservations(int $orderId): array
    {
        $result = $this->reservationModel->all([
            'order_id' => $orderId,
            'order_by' => ['created_at' => 'ASC'],
        ]);

        if (!$result->exists()) {
            return [];
        }

        return array_map(
            fn ($data) => InventoryReservation::fromArray($data),
            $result->asArray(),
        );
    }

    public function getDefaultWarehouseId(): int
    {
        $result = $this->warehouseModel->one([
            'is_primary' => true,
            'is_active' => true,
        ]);

        if (!$result->exists()) {
            throw new WarehouseException('No primary warehouse found');
        }

        return (int) $result->asArray()['id'];
    }

    private function createStockLevel(array $data): ?StockLevel
    {
        // Use persistence to save
        $result = $this->saveStockLevel($data);
        if (!$result->isSuccess()) {
            return null;
        }

        return $this->getStockLevel(
            $data['product_id'],
            $data['variant_id'] ?? null,
            $data['warehouse_id'],
        );
    }
}