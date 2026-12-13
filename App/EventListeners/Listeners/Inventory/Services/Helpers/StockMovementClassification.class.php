<?php

declare(strict_types=1);

/**
 * Output of StockMovementClassifier::classify().
 *
 * Rows in toInsert and toUpdate are the *incoming* payload shape, ready for
 * the enricher to attach context and compute quantities. toDeleteIds is a
 * list of ints.
 *
 * The three lists are mutually exclusive:
 *   - A row is either inserted, updated, or nothing.
 *   - A movement id is either in toDeleteIds, or it survived (either
 *     unchanged or updated).
 */
final class StockMovementClassification
{
    /**
     * @param array<int, array<string, mixed>> $toInsert
     * @param array<int, array<string, mixed>> $toUpdate
     * @param int[]                            $toDeleteIds
     */
    public function __construct(
        public readonly array $toInsert,
        public readonly array $toUpdate,
        public readonly array $toDeleteIds,
    ) {
    }

    public function isEmpty(): bool
    {
        return $this->toInsert === []
            && $this->toUpdate === []
            && $this->toDeleteIds === [];
    }

    public function insertCount(): int
    {
        return count($this->toInsert);
    }

    public function updateCount(): int
    {
        return count($this->toUpdate);
    }

    public function deleteCount(): int
    {
        return count($this->toDeleteIds);
    }
}