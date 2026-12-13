<?php

declare(strict_types=1);

final class StockItemModel extends Model
{
    /**
     * Reserve N units of AVAILABLE stock, FIFO (oldest received_at first).
     *
     * Locks the picked rows with SELECT ... FOR UPDATE so concurrent
     * outbound events cannot double-pick the same units. Must be called
     * inside a transaction — the lock is released on commit/rollback.
     *
     *
     * @throws RuntimeException when fewer than $quantity units are available
     *
     * @return list<array{item: StockItem, take: int}>
     */
    public function reserveFifo(
        int $productId,
        ?int $variantId,
        int $warehouseId,
        StockItemCondition $condition,
        int $quantity,
    ): array {
        if ($quantity <= 0) {
            throw new InvalidArgumentException(
                "reserveFifo expects a positive quantity, got {$quantity}.",
            );
        }

        // 1. Lock the candidate rows in FIFO order.
        $conditions['product_id'] = $productId;
        if ($variantId === null) {
            $conditions = array_merge($conditions, ['variant_id is null']);
        } else {
            $conditions['variant_id'] = $variantId;
        }

        $conditions = array_merge($conditions, [
            'warehouse_id' => $warehouseId,
            'item_condition' => $condition->value,
            'lifecycle_status' => StockLifecycleStatus::AVAILABLE->value,
            'ORDER BY' => 'received_at ASC, id ASC',   // see note
        ]);
        $result = $this->lockForUpdate($conditions);

        if ($result->isEmpty()) {
            throw new RuntimeException(
                "No AVAILABLE stock for product #{$productId}"
                . ($variantId !== null ? " variant #{$variantId}" : '')
                . " in warehouse #{$warehouseId}"
                . " (condition: {$condition->value}).",
            );
        }

        // 2. Walk the rows, accumulating `take` until $quantity is satisfied.
        $picked = [];
        $remaining = $quantity;

        $entities = $result->asClass();

        /** @var StockItem $item */
        foreach ($entities as $item) {
            if ($remaining <= 0) {
                break;
            }

            $available = $item->getQuantity();
            if ($available <= 0) {
                continue;   // defensive: skip empty lots
            }

            $take = min($available, $remaining);
            $picked[] = ['item' => $item, 'take' => $take];
            $remaining -= $take;
        }

        // 3. Bail out if we couldn't satisfy the full quantity.
        if ($remaining > 0) {
            $available = $quantity - $remaining;
            throw new RuntimeException(
                "Insufficient AVAILABLE stock for product #{$productId}"
                . " in warehouse #{$warehouseId}: requested {$quantity}, "
                . "only {$available} available.",
            );
        }

        return $picked;
    }

    /** @return list<StockItem> */
    public function findAllBySourceMovement(int $movementId): array
    {
        $result = $this->all(['source_movement_id' => $movementId]);

        if ($result->isEmpty()) {
            return [];
        }

        return array_values(array_filter(
            $result->asClass(),
            static fn ($e): bool => $e instanceof StockItem,
        ));
    }
}