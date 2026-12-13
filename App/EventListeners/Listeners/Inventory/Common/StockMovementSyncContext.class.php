<?php

declare(strict_types=1);

/**
 * Inputs to StockMovementSyncService::sync().
 *
 * A plain value object — no dependency on EventInterface, EventDataDTO, or
 * the event system. Any caller (event listener, CLI command, API endpoint,
 * CSV importer) constructs one of these and calls the service.
 */
final class StockMovementSyncContext
{
    /**
     * @param array<string, mixed> $formData  raw form payload (only the
     *                                         `movements` key is consumed,
     *                                         but we keep the whole array
     *                                         so future expansions don't
     *                                         require a new context shape)
     */
    public function __construct(
        public readonly int $eventId,
        public readonly string $operation,
        public readonly array $formData,
        public readonly int $warehouseId,
        public readonly ?int $performedBy,
        public readonly MovementType $movementType,
    ) {
    }

    /**
     * @return array<int|string, mixed>
     */
    public function rawMovements(): array
    {
        return $this->formData['movements'] ?? [];
    }

    /**
     * @param array<string, mixed> $formData
     */
    public static function create(
        int $eventId,
        string $operation,
        array $formData,
        int $warehouseId,
        ?int $performedBy,
        MovementType $movementType,
    ): self {
        return new self(
            eventId: $eventId,
            operation: $operation,
            formData: $formData,
            warehouseId: $warehouseId,
            performedBy: $performedBy,
            movementType: $movementType,
        );
    }
}