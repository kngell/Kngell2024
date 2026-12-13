<?php

declare(strict_types=1);

/**
 * Enriches movement rows with context (event id, movement type, warehouse,
 * performed by) and computed quantities (previous_quantity, new_quantity).
 *
 * The quantities are computed against the *net delta* of the whole save,
 * not the individual row's delta. This means:
 *   - previous_quantity = stock level before any change in this save
 *   - new_quantity      = stock level after all changes in this save apply
 *
 * For two inserts of 5 into a level at 100, both rows show {previous:100,
 * new:110}. That matches the user's mental model: "before this save, was
 * 100; after this save, will be 110."
 *
 * Does not mutate the locked levels — that's the service's job, applied
 * once per tuple via $netChanges. This separation is what makes delete-only
 * tuples update the level correctly.
 *
 * Every row emits the same set of keys. Optional fields (variant_id,
 * performed_by) are emitted as null rather than omitted, so that
 * Model::save() sees a uniform row shape regardless of insert vs update.
 *
 * Pure: no DB, no side effects.
 */
final class StockMovementRowEnricher
{
    public function __construct(
        private readonly StockLevelDeltaCalculator $deltaCalculator,
    ) {
    }

    /**
     * @param array<int, array<string, mixed>> $rows       normalized rows (inserts + updates)
     * @param array<string, StockLevel>        $levels     locked levels, keyed by tuple
     * @param array<string, int>               $netChanges tuple key => net delta for the save
     *
     * @return array<int, array<string, mixed>>
     */
    public function enrich(
        array $rows,
        MovementType $movementType,
        array $levels,
        array $netChanges,
        int $eventId,
        int $warehouseId,
        ?int $performedBy,
    ): array {
        $enriched = [];

        foreach ($rows as $line) {
            $variantId = $line['variant_id'] ?? null;
            $tupleKey = $this->deltaCalculator->tupleKey($line['product_id'], $variantId, $warehouseId);

            if (!isset($levels[$tupleKey])) {
                throw new RuntimeException(sprintf(
                    'No locked stock level for tuple "%s" (product %d, variant %s).',
                    $tupleKey,
                    $line['product_id'],
                    $variantId === null ? 'null' : (string) $variantId,
                ));
            }

            $previous = $levels[$tupleKey]->getQuantity();
            $netDelta = $netChanges[$tupleKey] ?? 0;
            $new = $previous + $netDelta;

            if ($new < 0) {
                throw new RuntimeException(sprintf(
                    'Stock level would go negative for tuple "%s": %d + %d = %d',
                    $tupleKey,
                    $previous,
                    $netDelta,
                    $new,
                ));
            }

            $enriched[] = $this->buildRow(
                line: $line,
                previous: $previous,
                new: $new,
                movementType: $movementType,
                eventId: $eventId,
                warehouseId: $warehouseId,
                performedBy: $performedBy,
                variantId: $variantId,
            );
        }

        return $enriched;
    }

    /**
     * @param array<string, mixed> $line
     *
     * @return array<string, mixed>
     */
    private function buildRow(
        array $line,
        int $previous,
        int $new,
        MovementType $movementType,
        int $eventId,
        int $warehouseId,
        ?int $performedBy,
        ?int $variantId,
    ): array {
        $enriched = [
            'stock_event_id' => $eventId,
            'product_id' => $line['product_id'],
            'variant_id' => $variantId,
            'movement_type' => $movementType->value,
            'quantity' => $line['quantity'],
            'previous_quantity' => $previous,
            'new_quantity' => $new,
            'item_condition' => $line['item_condition'],
            'warehouse_id' => $warehouseId,
            'performed_by' => $performedBy,
        ];

        // id is present only for update rows. Its presence is what tells
        // Model::save() this row is an update rather than an insert.
        if (isset($line['id'])) {
            $enriched['id'] = $line['id'];
        }

        return $enriched;
    }
}