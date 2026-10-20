<?php

declare(strict_types=1);

/**
 * Event listener that triggers stock movement synchronization for receipt
 * stock events on insert or update.
 *
 * Responsibilities (deliberately minimal):
 *   1. Gate on event type — only receipts trigger movement sync.
 *   2. Gate on operation   — only insert and update, never delete.
 *   3. Resolve the inputs the domain service needs (warehouse id, movement
 *      type, performed-by) from the raw form payload.
 *   4. Build a StockMovementSyncContext and delegate.
 *
 * All business logic lives in StockMovementSyncService. This class exists
 * only to translate "an event happened" into "the domain service should run
 * with these inputs." It has no state, no DB access, and no conditionals
 * beyond the two gates above.
 */
final class SyncStockMovementsListener implements EventListenerInterface
{
    public function __construct(
        private readonly StockMovementSyncService $syncService,
        private readonly IdValueNormalizer $idNormalizer,
    ) {
    }

    public function handle(EventInterface $event): ?StockMovementsSyncedResult
    {
        $dto = $event->getData();

        $eventId = (int) ($dto->getEntityId() ?? 0);
        if ($eventId <= 0) {
            throw new InvalidArgumentException(
                'SyncStockMovementsListener requires a valid stock_event_id.',
            );
        }

        $formData = $dto->getFormData();

        if (($formData['stock_event_type'] ?? null) !== StockEventType::RECEIPT->value) {
            return null;
        }

        $operation = strtolower($dto->getOperation()->value ?? '');
        if (!in_array($operation, ['insert', 'update'], true)) {
            return null;
        }

        $warehouseId = $this->idNormalizer->normalizeToInt($formData['warehouse_id'] ?? null);
        if ($warehouseId === null) {
            throw new InvalidArgumentException(
                'warehouse_id could not be resolved to a valid int.',
            );
        }

        $movementType = StockReferenceType::from(
            $formData['stock_reference_type'] ?? $formData['reference_type'],
        )->toMovementType();

        $context = new StockMovementSyncContext(
            eventId: $eventId,
            operation: $operation,
            formData: $formData,
            warehouseId: $warehouseId,
            performedBy: $this->resolvePerformedBy($formData),
            movementType: $movementType,
        );

        return $this->syncService->sync($context);
    }

    /**
     * @param array<string, mixed> $formData
     */
    private function resolvePerformedBy(array $formData): ?int
    {
        $raw = $formData['performed_by'] ?? null;

        if ($raw === null || $raw === '') {
            return null;
        }

        return $this->idNormalizer->normalizeToInt($raw);
    }
}