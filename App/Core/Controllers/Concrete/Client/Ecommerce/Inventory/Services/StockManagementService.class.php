<?php

declare(strict_types=1);

final class StockManagementService
{
    public function __construct(
        private WarehouseService $warehouseService,
        private InventoryQueryService $query,
    ) {
    }

    public function isAvailable(int $productId, ?int $variantId, int $quantity, ?int $warehouseId = null): bool
    {
        $warehouseId = $warehouseId ?? $this->getDefaultWarehouseId();
        $stockLevel = $this->query->getStockLevel($productId, $variantId, $warehouseId);

        if ($stockLevel === null) {
            return false;
        }

        return $stockLevel->getAvailableQuantity() >= $quantity;
    }

    public function getDefaultWarehouseId(): int
    {
        return $this->warehouseService->getPrimaryWarehouseId();
    }

    public function reserveStock(StockLevel $stockLevel, int $quantity): StockLevel
    {
        $newReserved = $stockLevel->getReservedQuantity() + $quantity;
        $newAvailable = $stockLevel->getQuantity() - $newReserved;

        $stockLevel->setReservedQuantity($newReserved);
        $stockLevel->setAvailableQuantity($newAvailable);
        $stockLevel->setStockLevelStatus($this->determineStatus($newAvailable));

        return $stockLevel;
    }

    public function deductStock(StockLevel $stockLevel, int $quantity): StockLevel
    {
        $newQuantity = $stockLevel->getQuantity() - $quantity;
        $newReserved = max(0, $stockLevel->getReservedQuantity() - $quantity);
        $newAvailable = $newQuantity - $newReserved;

        $stockLevel->setQuantity($newQuantity);
        $stockLevel->setReservedQuantity($newReserved);
        $stockLevel->setAvailableQuantity($newAvailable);
        $stockLevel->setStockLevelStatus($this->determineStatus($newAvailable));
        return $stockLevel;
    }

    public function releaseStock(StockLevel $stockLevel, int $quantity): StockLevel
    {
        $newReserved = max(0, $stockLevel->getReservedQuantity() - $quantity);
        $newAvailable = $stockLevel->getQuantity() - $newReserved;

        $stockLevel->setReservedQuantity($newReserved);
        $stockLevel->setAvailableQuantity($newAvailable);
        $stockLevel->setStockLevelStatus($this->determineStatus($newAvailable));

        return $stockLevel;
    }

    public function adjustStock(StockLevel $stockLevel, int $quantity): StockLevel
    {
        $newQuantity = $stockLevel->getQuantity() + $quantity;
        $newAvailable = $newQuantity - $stockLevel->getReservedQuantity();

        $stockLevel->setQuantity($newQuantity);
        $stockLevel->setAvailableQuantity($newAvailable);
        $stockLevel->setStockLevelStatus($this->determineStatus($newAvailable));

        return $stockLevel;
    }

    private function determineStatus(int $availableQuantity): StockLevelStatus
    {
        if ($availableQuantity <= 0) {
            return StockLevelStatus::OUT_OF_STOCK;
        }
        if ($availableQuantity < 10) {
            return StockLevelStatus::LOW_STOCK;
        }
        return StockLevelStatus::IN_STOCK;
    }
}