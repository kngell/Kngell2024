<?php

declare(strict_types=1);

/**
 * Diffs an incoming movements payload against the existing movements of a
 * stock event and produces a classification:
 *
 *   - toInsert    : rows without an id (new movements)
 *   - toUpdate    : rows with an id whose fields differ from the stored row
 *   - toDeleteIds : ids present in $existing but absent from $incoming
 *
 * Pure: no DB, no side effects, no state. Given the same inputs, always
 * produces the same output.
 *
 * Contract:
 *   - If an incoming row has an id that is not in $existing, the classifier
 *     throws. This is a "stale id" condition — the movement was deleted
 *     in another session, or the payload was tampered with. Callers should
 *     decide whether to recover (treat as insert) or fail. The classifier
 *     chooses fail, because silent recovery can mask real bugs.
 */
final class StockMovementClassifier
{
    /**
     * @param array<int, array<string, mixed>> $incoming
     *        Normalized rows (from StockMovementRowNormalizer).
     *        Each row: ['id' => ?int, 'product_id' => int, 'variant_id' => ?int,
     *                   'quantity' => int, 'item_condition' => string]
     * @param array<int, StockMovement> $existing
     *        Existing movements keyed by id.
     *
     * @throws RuntimeException when an incoming id is not found in $existing.
     */
    public function classify(array $incoming, array $existing): StockMovementClassification
    {
        $toInsert = [];
        $toUpdate = [];
        $survivingIds = [];

        foreach ($incoming as $line) {
            $id = $line['id'] ?? null;

            if ($id === null) {
                $toInsert[] = $line;
                continue;
            }

            if (!isset($existing[$id])) {
                throw new RuntimeException(sprintf(
                    'Movement id %d in payload does not exist for this event.',
                    $id,
                ));
            }

            // id is present and valid — the movement survives regardless of
            // whether any field changed.
            $survivingIds[$id] = true;

            if ($this->hasChanged($existing[$id], $line)) {
                $line['id'] = $id;
                $toUpdate[] = $line;
            }
        }

        // Anything in $existing but not in $survivingIds is orphaned.
        $toDeleteIds = array_values(
            array_diff(array_keys($existing), array_keys($survivingIds)),
        );

        return new StockMovementClassification($toInsert, $toUpdate, $toDeleteIds);
    }

    /**
     * Field-by-field comparison between a persisted movement and an incoming
     * row. True when any of the user-editable fields differ.
     *
     * id and stock_event_id are excluded on purpose:
     *   - id is the join key, identical by construction.
     *   - stock_event_id is the parent — always the same for both sides.
     *
     * previous_quantity, new_quantity, movement_type, warehouse_id, and
     * performed_by are not part of the incoming payload; they're computed
     * downstream by the enricher. Comparing them here would be meaningless.
     *
     * @param array<string, mixed> $line
     */
    private function hasChanged(StockMovement $movement, array $line): bool
    {
        return
            $movement->getProductId() !== $line['product_id']
            || $movement->getVariantId() !== $line['variant_id']
            || (int) $movement->getQuantity() !== $line['quantity']
            || $movement->getItemCondition()->value !== $line['item_condition'];
    }
}