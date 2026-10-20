<?php

declare(strict_types=1);
final class StockMovementsSyncedResult
{
    /**
     * @param int[] $movementIds
     */
    public function __construct(
        public readonly int $stockEventId,
        public readonly int $insertedCount,
        public readonly int $updatedCount,
        public readonly int $deletedCount,
        public readonly bool $changed,
        public readonly array $movementIds = [],
    ) {
    }

    public function count(): int
    {
        return count($this->movementIds);
    }

    public static function noChange(int $stockEventId): self
    {
        return new self(
            stockEventId: $stockEventId,
            insertedCount: 0,
            updatedCount: 0,
            deletedCount: 0,
            changed: false,
            movementIds: [],
        );
    }
}