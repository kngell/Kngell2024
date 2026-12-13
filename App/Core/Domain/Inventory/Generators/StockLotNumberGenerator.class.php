<?php

declare(strict_types=1);

/**
 * Produces stable, human-readable lot numbers for stock movements.
 *
 * Deterministic by design: the same movement always yields the same lot
 * number, so replaying projection (repair command, re-fired listener) is
 * idempotent — it cannot create a duplicate lot with a different code.
 *
 * Format (lot v1):
 *   create    : L-{Ymd of movement.created_at}-{movementId}
 *   restore   : L-{Ymd of movement.created_at}-{movementId}-R{cancellationEventId}
 *
 * Uniqueness: source_movement_id is unique per movement, and the restore
 * suffix embeds the cancellation event id — so a restored lot never
 * collides with the original (which still exists in depleted state).
 */
final class StockLotNumberGenerator
{
    private const PREFIX = 'L-';

    public function generateForMovement(StockMovement $movement): string
    {
        $createdAt = $movement->getCreatedAt();

        if ($createdAt === null) {
            throw new DomainException(
                'Cannot generate a lot number for a movement without created_at '
                . "(movement #{$movement->getId()}).",
            );
        }

        return self::PREFIX
            . $createdAt->format('Ymd')
            . '-'
            . $movement->getId();
    }

    public function generateForRestore(StockMovement $movement, int $cancellationEventId): string
    {
        return $this->generateForMovement($movement) . '-R' . $cancellationEventId;
    }
}