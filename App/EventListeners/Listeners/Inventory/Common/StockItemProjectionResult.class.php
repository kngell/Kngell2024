<?php

declare(strict_types=1);
final class StockItemProjectionResult
{
    public function __construct(
        public readonly int $eventId,
        public readonly int $itemsCreated,
        public readonly int $itemsDepleted,
        public readonly int $itemsVoided,
        public readonly array $lifecycleEventIds,
    ) {
    }

    public function hasChanges(): bool
    {
        return $this->itemsCreated > 0
            || $this->itemsDepleted > 0
            || $this->itemsVoided > 0;
    }
}