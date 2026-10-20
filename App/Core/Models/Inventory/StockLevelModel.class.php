<?php

declare(strict_types=1);

class StockLevelModel extends Model
{
    public function getStockCountForWarehouse(int $warehouseId): int
    {
        $result = $this->all([
            'warehouse_id' => $warehouseId,
            'quantity', '>', 0,
        ]);

        if (!$result->exists()) {
            return 0;
        }

        $total = 0;
        /** @var StockLevel $stock */
        foreach ($result->asClass() as $stock) {
            $total += $stock->getQuantity() ?? 0;
        }
        return $total;
    }

    public function lockAllFor(array $params): ?StockLevel
    {
        $conditions = [];

        foreach ($params as $param) {
            $conditions = array_merge($conditions, $this->buildConditions(
                $param['product_id'],
                $param['variant_id'],
                $param['warehouse_id'],
            ));
        }
        $result = $this->lockForUpdate($conditions);
        if (!$result->isSuccess()) {
            return null;
        }
        return $result->asClass();
    }

    public function lockFor(
        int $productId,
        ?int $variantId,
        int $warehouseId,
    ): StockLevel {
        // 1. Ensure the row exists
        if ($this->findFor($productId, $variantId, $warehouseId) === null) {
            $this->createEmpty($productId, $variantId, $warehouseId);
        }

        // 2. Acquire the row lock
        $this->lockForUpdate(
            $this->buildConditions($productId, $variantId, $warehouseId),
        );

        // 3. Re-read after lock — authoritative snapshot
        return $this->findFor($productId, $variantId, $warehouseId)
            ?? throw new RuntimeException(
                'stock_level row disappeared after lock for '
                . "product={$productId} variant=" . ($variantId ?? 'NULL')
                . " warehouse={$warehouseId}",
            );
    }

    public function findFor(
        int $productId,
        ?int $variantId,
        int $warehouseId,
    ): ?StockLevel {
        $result = $this->one(
            $this->buildConditions($productId, $variantId, $warehouseId),
        );

        return $result->isEmpty() ? null : $result->asClass(StockLevel::class);
    }

    public function createEmpty(
        int $productId,
        ?int $variantId,
        int $warehouseId,
    ): void {
        $keys = [];
        if ($productId <= 0) {
            throw new InvalidArgumentException(
                'createEmpty requires a valid product_id, got ' . $productId,
            );
        }
        $keys['product_id'] = $productId;

        if ($variantId !== null && $variantId > 0) {
            $keys['variant_id'] = $variantId;
        }
        if ($warehouseId > 0) {
            $keys['warehouse_id'] = $warehouseId;
        }

        $this->save(array_merge($keys, [
            'quantity' => 0,
            'reserved_quantity' => 0,
            'available_quantity' => 0,
            'low_stock_threshold' => 10,
            'reorder_point' => 20,
            'reorder_quantity' => 50,
            'stock_level_status' => 'out_of_stock',
            'is_backorder_allowed' => 0,
        ]));
    }

    /**
     * Flat token conditions shared by findFor / lockForUpdate.
     * Format matches what applyMixedConditions consumes.
     *
     * @return array<int, mixed>
     */
    private function buildConditions(
        int $productId,
        ?int $variantId,
        int $warehouseId,
    ): array {
        $conditions = [];
        if ($productId > 0) {
            $conditions = ['product_id', $productId];
        } else {
            $conditions = ['product_is is null'];
        }

        if ($warehouseId > 0) {
            $conditions = array_merge($conditions, ['warehouse_id', $warehouseId]);
        } else {
            $conditions = array_merge($conditions, ['warehouse_id is null']);
        }
        if ($variantId === null) {
            $conditions = array_merge($conditions, ['variant_id is null']);
        } else {
            $conditions = array_merge($conditions, ['variant_id', $variantId]);
        }

        return $conditions;
    }
}