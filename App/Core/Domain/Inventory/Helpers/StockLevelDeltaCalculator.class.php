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
    ): array {
        $net = [];

        // Index the two sets of ids we care about for O(1) lookup.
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

        // 1. Reverse old contributions of updated + deleted movements.
        foreach ($existing as $id => $movement) {
            $isUpdated = isset($updatedIds[$id]);
            $isDeleted = isset($deletedIds[$id]);

            if (!$isUpdated && !$isDeleted) {
                continue;
            }

            $key = $this->tupleKey(
                $movement->getProductId(),
                $movement->getVariantId(),
            );

            $oldDelta = StockLevelCalculator::signedDelta(
                $movementType,
                (int) $movement->getQuantity(),
            );

            $net[$key] = ($net[$key] ?? 0) - $oldDelta;
        }

        // 2. Add new contributions of updated + inserted movements.
        foreach ($toUpdate as $line) {
            $this->addContribution($net, $line, $movementType);
        }

        foreach ($toInsert as $line) {
            $this->addContribution($net, $line, $movementType);
        }

        // 3. Drop tuples with no net change.
        return array_filter($net, static fn (int $v): bool => $v !== 0);
    }

    /**
     * The tuple key used to identify a stock level row.
     * Product id and (optional) variant id, joined by ":".
     *
     * This method is public because the enricher needs the same key
     * computation to look up locked levels.
     */
    public function tupleKey(int $productId, ?int $variantId): string
    {
        return $productId . ':' . ($variantId ?? '');
    }

    /**
     * @param array<string, int>          $net
     * @param array<string, mixed>        $line
     */
    private function addContribution(
        array &$net,
        array $line,
        MovementType $movementType,
    ): void {
        $key = $this->tupleKey($line['product_id'], $line['variant_id'] ?? null);
        $newDelta = StockLevelCalculator::signedDelta($movementType, (int) $line['quantity']);

        $net[$key] = ($net[$key] ?? 0) + $newDelta;
    }
}