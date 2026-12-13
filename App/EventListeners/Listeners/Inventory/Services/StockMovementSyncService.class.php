<?php

declare(strict_types=1);

/**
 * Orchestrates the sync of stock movements for a stock event.
 *
 * Pipeline:
 *   1. Normalize incoming payload rows        → StockMovementRowNormalizer
 *   2. Load existing movements (update path)  → StockMovementModel
 *   3. Classify: insert / update / delete     → StockMovementClassifier
 *   4. Compute net delta per (product,variant) → StockLevelDeltaCalculator
 *   5. Early exit if nothing changed
 *   6. Lock affected stock levels (ordered)   → StockLevelModel
 *   7. Enrich rows with context + quantities  → StockMovementRowEnricher
 *   8. Bulk upsert movements                  → StockMovementModel
 *   9. Bulk delete orphans                    → StockMovementModel
 *  10. Apply net deltas to locked levels      (in-process)
 *  11. Bulk save stock levels                 → StockLevelModel
 *
 * Steps 1–4 and 7 are pure (no DB writes). Steps 6, 8, 9, 11 are the
 * DB-touching operations. Step 10 mutates the locked level objects in place
 * and is the source of truth for "how much did each level change."
 *
 * This service owns the movements collection end to end. Callers pass a
 * StockMovementSyncContext; the service returns a StockMovementsSyncedResult.
 */
final class StockMovementSyncService implements StockMovementSyncServiceInterface
{
    public function __construct(
        private readonly StockMovementModel $movementModel,
        private readonly StockLevelModel $stockLevelModel,
        private readonly StockMovementRowNormalizer $normalizer,
        private readonly StockMovementClassifier $classifier,
        private readonly StockLevelDeltaCalculator $deltaCalculator,
        private readonly StockMovementRowEnricher $enricher,
    ) {
    }

    public function sync(StockMovementSyncContext $context): StockMovementsSyncedResult
    {
        if ($context->movementType === MovementType::TRANSFER) {
            throw new RuntimeException(
                'Stock movement sync for transfers is not yet available. '
                . "Event #{$context->eventId} (TRANSFER) cannot be posted until the "
                . 'transfer expansion pipeline ships.',
            );
        }
        // 1. Normalize incoming rows. Empty draft rows are dropped here.
        $incoming = $this->normalizer->normalize($context->rawMovements());

        // 2. Load existing movements — only relevant on update.
        $existing = $this->loadExisting($context);

        // 3. Classify into insert / update / delete.
        $classification = $this->classifier->classify($incoming, $existing);

        // 4. Compute net delta per tuple. This is the source of truth for
        //    how much each level moves — it accounts for inserts, updates,
        //    and deletes uniformly.
        $netChanges = $this->deltaCalculator->compute(
            existing: $existing,
            toUpdate: $classification->toUpdate,
            toInsert: $classification->toInsert,
            toDeleteIds: $classification->toDeleteIds,
            movementType: $context->movementType,
            fallbackWarehouseId: $context->warehouseId,   // ← added
        );

        // 5. Nothing to do — return an empty result without touching the DB.
        if ($classification->isEmpty() && $netChanges === []) {
            return StockMovementsSyncedResult::noChange($context->eventId);
        }

        // 6. Lock every affected level in a deterministic order to prevent
        //    deadlocks under concurrent saves.
        $locked = $this->lockLevels($netChanges);

        // 7. Enrich rows: attach context, compute previous/new quantity
        //    against the net delta of the whole save.
        $toInsert = $this->enricher->enrich(
            rows: $classification->toInsert,
            movementType: $context->movementType,
            levels: $locked,
            netChanges: $netChanges,
            eventId: $context->eventId,
            warehouseId: $context->warehouseId,
            performedBy: $context->performedBy,
        );

        $toUpdate = $this->enricher->enrich(
            rows: $classification->toUpdate,
            movementType: $context->movementType,
            levels: $locked,
            netChanges: $netChanges,
            eventId: $context->eventId,
            warehouseId: $context->warehouseId,
            performedBy: $context->performedBy,
        );

        // 8. Bulk upsert movements (insert + update in one call).
        $movementsToSync = array_merge($toInsert, $toUpdate);
        if ($movementsToSync !== []) {
            $save = $this->movementModel->save($movementsToSync);
            if (!$save->isSuccess()) {
                throw new RuntimeException(
                    "Failed to synchronize stock movements for event {$context->eventId}.",
                );
            }
        }

        // 9. Bulk delete orphans.
        if ($classification->toDeleteIds !== []) {
            $delete = $this->movementModel->delete(['id' => $classification->toDeleteIds]);
            if (!$delete->isSuccess()) {
                throw new RuntimeException(
                    "Failed to delete orphan stock movements for event {$context->eventId}.",
                );
            }
        }

        // 10. Apply net deltas to the locked levels. Delete-only tuples
        //     arrive here too (no rows, but a net delta) — this is why the
        //     mutation is driven by $netChanges, not by enriched rows.
        foreach ($netChanges as $tupleKey => $delta) {
            $level = $locked[$tupleKey];
            $level->setQuantity($level->getQuantity() + $delta);
            $level->recomputeAvailableQuantity();
            $level->recomputeStockLevelStatus();
        }

        // 11. Bulk save stock levels.
        if ($locked !== []) {
            $levelSave = $this->stockLevelModel->save(array_values($locked));
            if (!$levelSave->isSuccess()) {
                throw new RuntimeException(
                    "Failed to update stock levels for event {$context->eventId}.",
                );
            }
        }

        return new StockMovementsSyncedResult(
            stockEventId: $context->eventId,
            insertedCount: count($toInsert),
            updatedCount: count($toUpdate),
            deletedCount: count($classification->toDeleteIds),
            changed: true,
        );
    }

    /**
     * @return int[]
     */
    private function collectMovementIds(int $eventId): array
    {
        $ids = [];

        foreach (
            $this->movementModel
                ->ids(['conditions' => ['stock_event_id' => $eventId]])
                ->asClass() as $row
        ) {
            $ids[] = (int) $row->getId();
        }

        return $ids;
    }

    /**
     * Load existing movements for the event when the operation is an update.
     * Keyed by movement id — this is the shape the classifier expects.
     *
     * On insert there are no prior movements, so return an empty map. This
     * means: any incoming row with an id will throw in the classifier
     * ("movement id X does not exist for this event"), which is the correct
     * behavior — you can't update a movement that was never created.
     *
     * @return array<int, StockMovement>
     */
    private function loadExisting(StockMovementSyncContext $context): array
    {
        if ($context->operation !== 'update') {
            return [];
        }

        $existing = [];

        foreach (
            $this->movementModel
                ->all(['stock_event_id' => $context->eventId])
                ->asClass() as $row
        ) {
            $existing[(int) $row->getId()] = $row;
        }

        return $existing;
    }

    /**
     * Lock every stock level that will change, in deterministic order.
     *
     * Sorting by tuple key string avoids lock-order deadlocks when two
     * concurrent saves touch the same set of tuples in different orders.
     *
     * @param  array<string, int> $netChanges
     *
     * @return array<string, StockLevel> keyed by tuple
     */
    private function lockLevels(array $netChanges): array
    {
        $tuples = array_keys($netChanges);
        sort($tuples, SORT_STRING);

        $locked = [];

        foreach ($tuples as $key) {
            [$productId, $variantId, $tupleWarehouseId] = explode(':', $key);

            $locked[$key] = $this->stockLevelModel->lockFor(
                (int) $productId,
                $variantId === '' ? null : (int) $variantId,
                (int) $tupleWarehouseId,   // ← per-tuple, not $warehouseId
            );
        }

        return $locked;
    }
}