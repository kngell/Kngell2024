<?php

declare(strict_types=1);

final class StockItemProjectionContext
{
    /**
     * @param list<StockMovement> $movements  persisted entities, loaded by
     *                                        the listener via stock_event_id
     */
    public function __construct(
        public readonly int $eventId,
        public readonly StockEventType $eventType,
        public readonly string $operation,     // 'insert' | 'update'
        public readonly StockEventStatus $status,
        public readonly int $warehouseId,
        public readonly array $movements,
        public readonly ?int $performedBy,
    ) {
    }
}
