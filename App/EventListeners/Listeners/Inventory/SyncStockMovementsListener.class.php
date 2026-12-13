<?php

declare(strict_types=1);

/**
 * Persists the stock_movement rows for a stock event.
 *
 * Runs inside the outer save transaction (EntityPersistTransactionRunner).
 * For every stock_event type we manage (all seven today, TRANSFER with a
 * guard until the transfer UX ships), this listener:
 *
 *   1. Resolves the event type from formData['stock_event_type'].
 *   2. Maps it to a MovementType via StockEventType::toMovementType().
 *   3. Resolves warehouse_id and performed_by.
 *   4. Delegates to StockMovementSyncService, which normalizes, classifies,
 *      computes deltas, and upserts the movement rows.
 *
 * Movement type comes from the EVENT type, not the REFERENCE type. A
 * receipt against an adjustment reference is still a purchase movement.
 */
final class SyncStockMovementsListener implements EventListenerInterface
{
    public function __construct(
        private readonly StockMovementSyncServiceInterface $syncService,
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

        $eventType = StockEventType::tryFrom($formData['stock_event_type'] ?? '');
        if ($eventType === null) {
            return null;   // not a stock event we manage
        }

        if ($eventType === StockEventType::TRANSFER) {
            throw new RuntimeException(
                'Stock movement sync for transfers is not yet available. '
                . "Event #{$eventId} (TRANSFER) cannot be posted until the "
                . 'transfer expansion pipeline ships.',
            );
        }

        $operation = strtolower($dto->getOperation()->value ?? '');
        if (!in_array($operation, ['insert', 'update'], true)) {
            return null;
        }

        $warehouseId = $this->idNormalizer->normalizeToInt(
            $formData['warehouse_id'] ?? null,
        );
        if ($warehouseId === null) {
            throw new InvalidArgumentException(
                'warehouse_id could not be resolved to a valid int.',
            );
        }

        $context = new StockMovementSyncContext(
            eventId:      $eventId,
            operation:    $operation,
            formData:     $formData,
            warehouseId:  $warehouseId,
            performedBy:  $this->resolvePerformedBy($formData),
            movementType: $eventType->toMovementType(),
        );

        return $this->syncService->sync($context);
    }

    /** @param array<string, mixed> $formData */
    private function resolvePerformedBy(array $formData): ?int
    {
        $raw = $formData['performed_by'] ?? null;

        if ($raw === null || $raw === '') {
            return null;
        }

        return $this->idNormalizer->normalizeToInt($raw);
    }
}