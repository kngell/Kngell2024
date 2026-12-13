<?php

declare(strict_types=1);

/**
 * The single writer of StockItem lifecycle state.
 *
 * Two write paths, deliberately separate:
 *
 *   - transition()     → status changes ONLY (RECEIVED→AVAILABLE, →DEPLETED, …)
 *   - adjustQuantity() → quantity changes ONLY, status unchanged (partial picks)
 *
 * Both append an immutable StockItemEvent row (the audit trail) and both
 * are expected to run inside the caller's DB transaction. Neither opens
 * its own transaction — see EntityPersistTransactionRunner (W1).
 *
 * No other class may call StockItem::setLifecycleStatus() directly.
 */
final class StockItemLifecycleService
{
    public function __construct(
        private readonly StockItemModel $itemsModel,
        private readonly StockItemEventModel $eventsModel,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * Perform a single lifecycle STATUS transition on a stock item.
     *
     * @throws DomainException on illegal transition or missing depletion params
     */
    public function transition(
        StockItem $item,
        StockLifecycleStatus $to,
        string $causedByType,
        ?int $causedById = null,
        ?string $note = null,
        ?int $quantity = null,
        ?StockDepletionReason $depletedReason = null,
        ?int $depletedByMovementId = null,
    ): StockItemEvent {
        $from = $item->getLifecycleStatus();

        StockItemLifecycleTransition::assertCanTransition($from, $to, $item->getId());

        $now = $this->clock->now();
        $quantity ??= $item->getQuantity();

        if ($quantity <= 0) {
            throw new DomainException(
                "Cannot transition stock item #{$item->getId()} with non-positive quantity ({$quantity}).",
            );
        }

        if ($to === StockLifecycleStatus::DEPLETED) {
            if ($depletedReason === null) {
                throw new DomainException(
                    "Depleting stock item #{$item->getId()} requires a depletedReason.",
                );
            }
            if ($depletedByMovementId === null) {
                throw new DomainException(
                    "Depleting stock item #{$item->getId()} requires a depletedByMovementId.",
                );
            }
        } elseif ($depletedReason !== null || $depletedByMovementId !== null) {
            throw new DomainException(
                'depletedReason / depletedByMovementId are only valid when target is DEPLETED '
                . "(item #{$item->getId()}, target {$to->value}).",
            );
        }

        // 1. Append the immutable audit row (single round-trip, hydrated result).
        $eventResult = $this->eventsModel->save([
            'stock_item_id' => $item->getId(),
            'from_status' => $from->value,
            'to_status' => $to->value,
            'quantity' => $quantity,
            'occurred_at' => $now,
            'caused_by_type' => $causedByType,
            'caused_by_id' => $causedById,
            'note' => $note,
        ], ['returning' => '*']);

        if (!$eventResult->isSuccess()) {
            throw new RuntimeException(
                "Failed to append stock_item_event for stock item #{$item->getId()}.",
            );
        }

        /** @var StockItemEvent $event */
        $event = $eventResult->asClass();

        // 2. Project the new state onto the item.
        $item->setLifecycleStatus($to);

        if ($to === StockLifecycleStatus::DEPLETED) {
            $item->setDepletedAt($now);
            $item->setDepletedReason($depletedReason);
            $item->setDepletedMovementId($depletedByMovementId);
        }
        $itemResult = $this->itemsModel->save($item, ['returning' => '*']);

        if (!$itemResult->isSuccess()) {
            throw new RuntimeException(
                "Failed to persist stock item #{$item->getId()} after transition.",
            );
        }

        return $event;
    }

    public function recordCreation(
        StockItem $item,
        string $causedByType,
        ?int $causedById = null,
        ?string $note = null,
    ): StockItemEvent {
        if ($item->getLifecycleStatus() !== StockLifecycleStatus::RECEIVED) {
            throw new DomainException(
                'recordCreation expects a freshly created item in RECEIVED, '
                . "got {$item->getLifecycleStatus()->value} for stock item #{$item->getId()}.",
            );
        }

        $now = $this->clock->now();

        $result = $this->eventsModel->save([
            'stock_item_id' => $item->getId(),
            'from_status' => null,
            'to_status' => StockLifecycleStatus::RECEIVED->value,
            'quantity' => $item->getQuantity(),
            'occurred_at' => $now,
            'caused_by_type' => $causedByType,
            'caused_by_id' => $causedById,
            'note' => $note,
        ], ['returning' => '*']);

        if (!$result->isSuccess()) {
            throw new RuntimeException(
                "Failed to record creation event for stock item #{$item->getId()}.",
            );
        }

        return $result->asClass();
    }

    /**
     * Reduce a stock item's quantity WITHOUT changing its status.
     *
     * Used for partial picks: take `take` units from a lot of `X`, leaving
     * the lot in its current status with `X - take` units and an audit row
     * recording the `take` units moved.
     *
     * If you want to consume the whole lot, call transition(...DEPLETED)
     * instead — this method refuses to leave a zero-quantity non-depleted item.
     *
     * @throws DomainException on invalid quantity
     */
    public function adjustQuantity(
        StockItem $item,
        int $newQuantity,
        string $causedByType,
        ?int $causedById = null,
        ?string $note = null,
        ?StockDepletionReason $depletedReason = null,
    ): StockItemEvent {
        $current = $item->getQuantity();

        if ($newQuantity >= $current) {
            throw new DomainException(
                "adjustQuantity must reduce stock item #{$item->getId()} "
                . "(current {$current}, requested {$newQuantity}). "
                . 'Use inbound creation or transition() for growth/status changes.',
            );
        }

        if ($newQuantity < 0) {
            throw new DomainException(
                "adjustQuantity cannot leave a negative quantity on stock item #{$item->getId()}.",
            );
        }

        if ($newQuantity === 0) {
            throw new DomainException(
                "adjustQuantity would leave stock item #{$item->getId()} at zero. "
                . 'Use transition(... DEPLETED, depletedReason, depletedByMovementId) instead.',
            );
        }

        $now = $this->clock->now();
        $unitsRemoved = $current - $newQuantity;
        $status = $item->getLifecycleStatus();

        // 1. Append the audit row — same-status, quantity = units removed.
        $eventResult = $this->eventsModel->save([
            'stock_item_id' => $item->getId(),
            'from_status' => $status->value,
            'to_status' => $status->value,
            'quantity' => $unitsRemoved,
            'occurred_at' => $now,
            'caused_by_type' => $causedByType,
            'caused_by_id' => $causedById,
            'note' => $note ?? "Partial depletion ({$unitsRemoved} of {$current})."
            . ($depletedReason !== null ? " Reason: {$depletedReason->value}." : ''),
        ], ['returning' => '*']);

        if (!$eventResult->isSuccess()) {
            throw new RuntimeException(
                'Failed to append stock_item_event for partial depletion of '
                . "stock item #{$item->getId()}.",
            );
        }

        /** @var StockItemEvent $event */
        $event = $eventResult->asClass();

        // 2. Shrink the item (entity mutation + persisted quantity).
        $item->setQuantity($newQuantity);
        $itemResult = $this->itemsModel->save($item);

        // $itemResult = $this->itemsModel->save([
        //     'id' => $item->getId(),
        //     'quantity' => $newQuantity,
        // ]);

        if (!$itemResult->isSuccess()) {
            throw new RuntimeException(
                "Failed to update quantity for stock item #{$item->getId()}.",
            );
        }

        return $event;
    }
}