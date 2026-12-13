<?php

declare(strict_types=1);

final class ProjectStockItemsFromEventListener implements EventListenerInterface
{
    public function __construct(
        private readonly StockItemProjectionService $projectionService,
        private readonly StockMovementModel $movementsModel,
        private readonly StockEventModel $eventsModel,
        private readonly IdValueNormalizer $idNormalizer,
        private readonly ClockInterface $clock,
    ) {
    }

    public function handle(EventInterface $event): ?StockItemProjectionResult
    {
        $dto = $event->getData();

        $eventId = (int) ($dto->getEntityId() ?? 0);
        if ($eventId <= 0) {
            throw new InvalidArgumentException(
                'ProjectStockItemsFromEventListener requires a valid stock_event_id.',
            );
        }

        $operation = strtolower($dto->getOperation()->value ?? '');
        if (!in_array($operation, ['insert', 'update'], true)) {
            return null;
        }

        $formData = $dto->getFormData();

        $status = StockEventStatus::tryFrom($formData['event_status'] ?? '');
        if ($status === null || !in_array($status, [
            StockEventStatus::POSTED,
            StockEventStatus::CANCELLED,
        ], true)) {
            return null;
        }

        $eventType = StockEventType::tryFrom($formData['stock_event_type'] ?? '');
        if ($eventType === null) {
            throw new InvalidArgumentException('stock_event_type could not be resolved.');
        }

        $warehouseId = $this->idNormalizer->normalizeToInt($formData['warehouse_id'] ?? null);
        if ($warehouseId === null) {
            throw new InvalidArgumentException(
                'warehouse_id could not be resolved to a valid int.',
            );
        }

        $movements = $this->movementsModel
            ->all(['stock_event_id' => $eventId])
            ->asClass();

        if ($movements === [] && $status !== StockEventStatus::CANCELLED) {
            throw new RuntimeException(
                "No stock_movement rows found for posted event #{$eventId} "
                . "({$eventType->value}). SyncStockMovementsListener must write "
                . 'movements for this event type before projection.',
            );
        }

        $context = new StockItemProjectionContext(
            eventId:     $eventId,
            eventType:   $eventType,
            operation:   $operation,
            status:      $status,
            warehouseId: $warehouseId,
            movements:   $movements,
            performedBy: $this->resolvePerformedBy($formData),
        );

        $result = $this->projectionService->project($context);

        $this->eventsModel->markProjected($eventId, $this->clock->now());

        return $result;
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