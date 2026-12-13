<?php

declare(strict_types=1);

/**
 * Computes the net signed delta to apply to each stock level, given a set
 * of movements that are being updated, inserted, or deleted.
 *
 * For each (product, variant) tuple:
 *   1. Reverse the old contribution of every movement being updated or deleted.
 *   2. Apply the new contribution of every movement being inserted or updated.
 *   3. Sum the result.
 *
 * Tuples whose net delta is zero are excluded — there is no reason to lock
 * or update a stock level that doesn't change.
 *
 * Pure: no DB, no side effects, no state. Deterministic given the same input.
 *
 * Movement-type semantics come from StockLevelCalculator::signedDelta():
 *   - "always increase" types ignore the sign of quantity (use abs).
 *   - "always decrease" types force the result negative.
 *   - "sign-dependent" types preserve the caller's sign.
 *
 * The reverse operation is simply `-signedDelta(...)`, which is correct for
 * all three modes.
 */
final class StockLevelDeltaCalculator
{
    /**
     * @param array<int, StockMovement>        $existing   keyed by id
     * @param array<int, array<string, mixed>> $toUpdate   incoming rows with an id
     * @param array<int, array<string, mixed>> $toInsert   incoming rows without an id
     * @param int[]                            $toDeleteIds
     *
     * @return array<string, int>  tupleKey => net delta (zero deltas filtered)
     */
    public function compute(
        array $existing,
        array $toUpdate,
        array $toInsert,
        array $toDeleteIds,
        MovementType $movementType,
        int $fallbackWarehouseId = 0,
    ): array {
        $net = [];

        $updatedIds = [];
        foreach ($toUpdate as $line) {
            if (isset($line['id'])) {
                $updatedIds[(int) $line['id']] = true;
            }
        }

        $deletedIds = [];
        foreach ($toDeleteIds as $id) {
            $deletedIds[(int) $id] = true;
        }

        foreach ($existing as $id => $movement) {
            if (!isset($updatedIds[$id]) && !isset($deletedIds[$id])) {
                continue;
            }

            $key = $this->tupleKey(
                $movement->getProductId(),
                $movement->getVariantId(),
                $movement->getWarehouseId(),   // ← added
            );

            $oldDelta = StockLevelCalculator::signedDelta(
                $movementType,
                (int) $movement->getQuantity(),
            );

            $net[$key] = ($net[$key] ?? 0) - $oldDelta;
        }

        foreach ($toUpdate as $line) {
            $this->addContribution($net, $line, $movementType, $fallbackWarehouseId);
        }
        foreach ($toInsert as $line) {
            $this->addContribution($net, $line, $movementType, $fallbackWarehouseId);
        }

        return array_filter($net, static fn (int $v): bool => $v !== 0);
    }

    public function tupleKey(int $productId, ?int $variantId, int $warehouseId): string
    {
        return $productId . ':' . ($variantId ?? '') . ':' . $warehouseId;
    }

    private function addContribution(
        array &$net,
        array $line,
        MovementType $movementType,
        int $fallbackWarehouseId,
    ): void {
        $resolvedWarehouseId = (int) ($line['warehouse_id'] ?? $fallbackWarehouseId);

        if ($resolvedWarehouseId <= 0) {
            throw new DataAccessLayerException(
                'Movement line is missing warehouse_id and no fallback was supplied '
                . "(product {$line['product_id']}, qty {$line['quantity']}).",
            );
        }

        $key = $this->tupleKey(
            (int) $line['product_id'],
            isset($line['variant_id']) && $line['variant_id'] !== '' ? (int) $line['variant_id'] : null,
            $resolvedWarehouseId,
        );
        $newDelta = StockLevelCalculator::signedDelta($movementType, (int) $line['quantity']);

        $net[$key] = ($net[$key] ?? 0) + $newDelta;
    }
}