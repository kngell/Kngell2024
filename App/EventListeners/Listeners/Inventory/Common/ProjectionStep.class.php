<?php

declare(strict_types=1);

final class ProjectionStep
{
    /** @param list<int> $eventIds */
    public function __construct(
        public readonly int $created,
        public readonly int $depleted,
        public readonly array $eventIds,
    ) {
    }

    public static function empty(): self
    {
        return new self(created: 0, depleted: 0, eventIds: []);
    }
}