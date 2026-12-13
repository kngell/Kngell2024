<?php

declare(strict_types=1);

/**
 * Projects a stock event into concrete stock_item rows and lifecycle events.
 *
 * Status-driven dispatch:
 *   POSTED    → postEvent()   → inbound / outbound / transfer / adjustment
 *   CANCELLED → voidEvent()   → restore depleted items, void created items
 *
 * Operates on already-persisted StockMovement entities. Never touches the
 * raw form payload. Runs inside the caller's DB transaction — throws on
 * any inconsistency so the outer transaction rolls back.
 */
final class StockItemProjectionService
{
    public function __construct(
        private readonly StockItemModel $itemsModel,
        private readonly StockItemEventModel $eventsModel,
        private readonly StockItemFactory $factory,
        private readonly StockItemLifecycleService $lifecycle,
        private readonly StockMovementModel $movementsModel,
        private readonly StockLotNumberGenerator $lotNumbers,
    ) {
    }

    public function project(StockItemProjectionContext $context): StockItemProjectionResult
    {
        return match (true) {
            $context->status === StockEventStatus::CANCELLED
                => $this->voidEvent($context),

            $context->status === StockEventStatus::POSTED
                => $this->postEvent($context),

            default
            => $this->emptyResult($context),
        };
    }

    private function emptyResult(StockItemProjectionContext $context): StockItemProjectionResult
    {
        return new StockItemProjectionResult(
            eventId:           $context->eventId,
            itemsCreated:      0,
            itemsDepleted:     0,
            itemsVoided:       0,
            lifecycleEventIds: [],
        );
    }

    private function postEvent(StockItemProjectionContext $context): StockItemProjectionResult
    {
        $created = 0;
        $depleted = 0;
        $eventIds = [];

        /** @var StockMovement $movement */
        foreach ($context->movements as $movement) {
            $step = match ($context->eventType) {
                StockEventType::RECEIPT,
                StockEventType::RETURN
                    => $this->projectInbound($context, $movement),

                StockEventType::SALE
                    => $this->projectOutbound($context, $movement, StockDepletionReason::SALE),

                StockEventType::WRITE_OFF
                    => $this->projectOutbound($context, $movement, StockDepletionReason::WRITE_OFF),

                StockEventType::TRANSFER
                    => $this->projectTransfer($context, $movement),

                StockEventType::CYCLE_COUNT,
                StockEventType::ADJUSTMENT
                    => $movement->getQuantity() > 0
                        ? $this->projectInbound($context, $movement)
                        : $this->projectOutbound($context, $movement, StockDepletionReason::ADJUSTMENT),
            };

            $created += $step->created;
            $depleted += $step->depleted;
            $eventIds = array_merge($eventIds, $step->eventIds);
        }

        return new StockItemProjectionResult(
            eventId:           $context->eventId,
            itemsCreated:      $created,
            itemsDepleted:     $depleted,
            itemsVoided:       0,
            lifecycleEventIds: $eventIds,
        );
    }

    private function projectTransfer(
        StockItemProjectionContext $context,
        StockMovement $movement,
    ): ProjectionStep {
        $qty = $movement->getQuantity();

        if ($qty === 0) {
            throw new RuntimeException(
                "Transfer movement #{$movement->getId()} has zero quantity; "
                . 'transfers must be non-zero (one negative + one positive row).',
            );
        }

        return $qty < 0
            ? $this->projectOutbound($context, $movement, StockDepletionReason::TRANSFER)
            : $this->projectInbound($context, $movement);
    }

    private function projectInbound(
        StockItemProjectionContext $context,
        StockMovement $movement,
        ?int $warehouseOverride = null,
    ): ProjectionStep {
        if ($this->itemsModel->exists(['source_movement_id' => $movement->getId()])) {
            return ProjectionStep::empty();
        }

        $warehouse = $warehouseOverride ?? $movement->getWarehouseId();

        $newItems = $this->factory->createFor(
            movement:    $movement,
            eventId:     $context->eventId,
            warehouseId: $warehouse,
        );

        $eventIds = [];

        foreach ($newItems as $item) {
            $event = $this->lifecycle->recordCreation(
                item:         $item,
                causedByType: 'stock_event',
                causedById:   $context->eventId,
                note:         "Created by {$context->eventType->value} #{$context->eventId}.",
            );
            $eventIds[] = (int) $event->getId();
        }

        return new ProjectionStep(created: count($newItems), depleted: 0, eventIds: $eventIds);
    }

    private function projectOutbound(
        StockItemProjectionContext $context,
        StockMovement $movement,
        StockDepletionReason $depletedReason,
    ): ProjectionStep {
        $alreadyDepleted = $this->countAlreadyDepleted($movement->getId(), $context->eventId);

        $needed = abs($movement->getQuantity()) - $alreadyDepleted;
        if ($needed <= 0) {
            return ProjectionStep::empty();
        }

        $picked = $this->itemsModel->reserveFifo(
            productId:   $movement->getProductId(),
            variantId:   $movement->getVariantId(),
            warehouseId: $movement->getWarehouseId(),
            condition:   $movement->getItemCondition(),
            quantity:    $needed,
        );

        $taken = 0;
        $eventIds = [];
        $note = "Depleted by {$context->eventType->value} #{$context->eventId}.";

        foreach ($picked as ['item' => $item, 'take' => $take]) {
            /** @var StockItem $item */
            if ($take < $item->getQuantity()) {
                $event = $this->lifecycle->adjustQuantity(
                    item:           $item,
                    newQuantity:    $item->getQuantity() - $take,
                    causedByType:   'stock_event',
                    causedById:     $context->eventId,
                    note:           $note,
                    depletedReason: $depletedReason,
                );
            } else {
                $event = $this->lifecycle->transition(
                    item:                 $item,
                    to:                   StockLifecycleStatus::DEPLETED,
                    causedByType:         'stock_event',
                    causedById:           $context->eventId,
                    note:                 $note,
                    quantity:             $take,
                    depletedReason:       $depletedReason,
                    depletedByMovementId: $movement->getId(),
                );
            }

            $taken += $take;
            $eventIds[] = (int) $event->getId();
        }

        return new ProjectionStep(created: 0, depleted: $taken, eventIds: $eventIds);
    }

    private function voidEvent(StockItemProjectionContext $context): StockItemProjectionResult
    {
        $createdByEvent = $this->itemsModel->all([
            'source_event_id' => $context->eventId,
        ])->asClass();

        $depletedByEvent = $this->itemsModel->all([
            'depleted_movement_id' => $this->movementIdsForEvent($context->eventId),
        ])->asClass();

        $items = $this->mergeItemResults($createdByEvent, $depletedByEvent);

        $voided = 0;
        $eventIds = [];

        foreach ($items as $item) {
            /** @var StockItem $item */
            if ($this->wasCancelled($item->getId(), $context->eventId)) {
                continue;
            }

            if ($item->getLifecycleStatus() === StockLifecycleStatus::DEPLETED) {
                $movement = $this->movementsModel->find($item->getSourceMovementId())->asClass();
                if (!$movement instanceof StockMovement) {
                    throw new RuntimeException(
                        "Cannot restore stock item #{$item->getId()}: "
                        . 'source movement not found.',
                    );
                }

                $lotNumber = $this->lotNumbers->generateForRestore(
                    $movement,
                    $context->eventId,
                );

                $restored = $this->factory->createRestored(
                    depleted: $item,
                    cancellationEventId: $context->eventId,
                    lotNumber: $lotNumber,
                );
                $event = $this->lifecycle->recordCreation(
                    item: $restored,                    // ← was $item
                    causedByType: 'stock_event_cancellation',   // ← was 'stock_event'
                    causedById: $context->eventId,
                    note: 'Event cancelled — item restored.',
                );
            } else {
                $event = $this->lifecycle->transition(
                    item: $item,
                    to: StockLifecycleStatus::DEPLETED,
                    causedByType: 'stock_event_cancellation',
                    causedById: $context->eventId,
                    note: 'Event cancelled — item voided.',
                    quantity: $item->getQuantity(),
                    depletedReason:       StockDepletionReason::EVENT_CANCELLED,
                    depletedByMovementId: $item->getSourceMovementId(),
                );
            }

            $eventIds[] = (int) $event->getId();
            $voided++;
        }

        return new StockItemProjectionResult(
            eventId:           $context->eventId,
            itemsCreated:      0,
            itemsDepleted:     0,
            itemsVoided:       $voided,
            lifecycleEventIds: $eventIds,
        );
    }

    private function countAlreadyDepleted(int $movementId, int $eventId): int
    {
        return $this->eventsModel->sumQuantity([
            'caused_by_type' => 'stock_event',
            'caused_by_id' => $eventId,
            'stock_item_id' => $this->itemIdsForMovement($movementId),
        ]);
    }

    /** @return list<int> */
    private function movementIdsForEvent(int $eventId): array
    {
        $ids = [];
        foreach ($this->movementsModel->ids(['stock_event_id' => $eventId])->asClass() as $row) {
            $ids[] = (int) $row->getId();
        }
        return $ids;
    }

    /** @return list<int> */
    private function itemIdsForMovement(int $movementId): array
    {
        $ids = [];
        foreach ($this->itemsModel->ids(['depleted_movement_id' => $movementId])->asClass() as $row) {
            $ids[] = (int) $row->getId();
        }
        return $ids;
    }

    private function wasCancelled(int $itemId, int $eventId): bool
    {
        // 1. Direct cancellation event on the item.
        if ($this->eventsModel->exists([
            'stock_item_id' => $itemId,
            'caused_by_type' => 'stock_event_cancellation',
            'caused_by_id' => $eventId,
        ])) {
            return true;
        }

        // 2. For a DEPLETED item, the cancellation event lives on the RESTORED
        //    item created by the first cancel. Look it up.
        $restoredItems = $this->itemsModel->all([
            'restored_from_item_id' => $itemId,
        ])->asClass();

        foreach ($restoredItems as $restored) {
            if ($this->eventsModel->exists([
                'stock_item_id' => $restored->getId(),
                'caused_by_type' => 'stock_event_cancellation',
                'caused_by_id' => $eventId,
            ])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, StockItem> $a
     * @param  array<int, StockItem> $b
     *
     * @return list<StockItem>
     */
    private function mergeItemResults(array $a, array $b): array
    {
        $merged = [];
        $seen = [];

        foreach ([$a, $b] as $items) {
            foreach ($items as $item) {
                /** @var StockItem $item */
                if (isset($seen[$item->getId()])) {
                    continue;
                }
                $seen[$item->getId()] = true;
                $merged[] = $item;
            }
        }

        return $merged;
    }
}