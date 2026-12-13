<?php

declare(strict_types=1);

final class StockItemLifecycleTransition
{
    /** @var array<value-of<StockLifecycleStatus>, list<StockLifecycleStatus>> */
    private const GRAPH = [
        StockLifecycleStatus::RECEIVED->value => [
            StockLifecycleStatus::QUARANTINED,
            StockLifecycleStatus::AVAILABLE,
            StockLifecycleStatus::REJECTED,
            StockLifecycleStatus::DEPLETED,
        ],
        StockLifecycleStatus::QUARANTINED->value => [
            StockLifecycleStatus::AVAILABLE,
            StockLifecycleStatus::REJECTED,
            StockLifecycleStatus::DEPLETED,
        ],
        StockLifecycleStatus::AVAILABLE->value => [
            StockLifecycleStatus::QUARANTINED,
            StockLifecycleStatus::REJECTED,
            StockLifecycleStatus::DEPLETED,
        ],
        StockLifecycleStatus::REJECTED->value => [
            StockLifecycleStatus::DEPLETED,
        ],
        StockLifecycleStatus::DEPLETED->value => [],
    ];

    public static function canTransition(
        StockLifecycleStatus $from,
        StockLifecycleStatus $to,
    ): bool {
        if ($from === $to) {
            return false;
        }

        if (!array_key_exists($from->value, self::GRAPH)) {
            throw new LogicException(
                "StockItemLifecycleTransition::GRAPH is missing a case for '{$from->value}'. "
                . 'Update the graph when adding a StockLifecycleStatus case.',
            );
        }

        return in_array($to, self::GRAPH[$from->value], true);
    }

    public static function assertCanTransition(
        StockLifecycleStatus $from,
        StockLifecycleStatus $to,
        ?int $itemId = null,
    ): void {
        if ($from === $to) {
            throw new DomainException(
                "Cannot transition stock item #{$itemId} to its current status "
                . "({$from->value}). Use adjustQuantity() for quantity changes.",
            );
        }

        if (!self::canTransition($from, $to)) {
            throw new DomainException(
                "Illegal stock item transition: {$from->value} → {$to->value} "
                . "for stock item #{$itemId}.",
            );
        }
    }

    /** @return list<StockLifecycleStatus> */
    public static function allowedTargets(StockLifecycleStatus $from): array
    {
        if (!array_key_exists($from->value, self::GRAPH)) {
            throw new LogicException(
                "StockItemLifecycleTransition::GRAPH is missing a case for '{$from->value}'.",
            );
        }

        return self::GRAPH[$from->value];
    }
}