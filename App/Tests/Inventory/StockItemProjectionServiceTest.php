<?php

declare(strict_types=1);

final class StockItemProjectionServiceTest extends DatabaseTestCase
{
    private StockItemProjectionService $projectionService;
    private StockLotNumberGenerator $lotNumbers;
    private StockItemFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->projectionService = $this->app->get(StockItemProjectionService::class);
        $this->lotNumbers = $this->app->get(StockLotNumberGenerator::class);
        $this->factory = $this->app->get(StockItemFactory::class);
    }

    // ─── POSTED RECEIPT — happy path ─────────────────────────────

    public function test_posted_receipt_creates_stock_items_in_received_state(): void
    {
        $warehouseId = $this->ensureWarehouse();
        $productId = $this->ensureProduct();
        $userId = $this->ensureUser();

        $eventId = $this->ensureStockEvent($warehouseId);
        $movementId = $this->ensureStockMovement($eventId, $productId, $warehouseId);

        $movements = $this->movementModel
            ->all(['stock_event_id' => $eventId])
            ->asClass();
        self::assertCount(1, $movements);

        $context = new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::RECEIPT,
            operation: 'insert',
            status: StockEventStatus::POSTED,
            warehouseId: $warehouseId,
            movements: $movements,
            performedBy: $userId,
        );

        $result = $this->projectionService->project($context);

        // ── Result shape
        self::assertSame($eventId, $result->eventId);
        self::assertSame(1, $result->itemsCreated);
        self::assertSame(0, $result->itemsDepleted);
        self::assertSame(0, $result->itemsVoided);
        self::assertCount(1, $result->lifecycleEventIds);
        self::assertTrue($result->hasChanges());

        // ── stock_item row
        $items = $this->itemModel
            ->all(['source_event_id' => $eventId])
            ->asClass();
        self::assertCount(1, $items);
        $item = $items[0];

        self::assertSame($productId, $item->getProductId());
        self::assertSame($warehouseId, $item->getWarehouseId());
        self::assertSame(10, $item->getQuantity());
        self::assertSame(StockLifecycleStatus::RECEIVED, $item->getLifecycleStatus());
        self::assertSame($movementId, $item->getSourceMovementId());
        self::assertSame($eventId, $item->getSourceEventId());

        // Deterministic lot number — replay generates the same one
        $expectedLot = $this->lotNumbers->generateForMovement($movements[0]);
        self::assertSame($expectedLot, $item->getLotNumber());

        // ── stock_item_event row (audit trail)
        $auditRows = $this->eventsModel
            ->all(['stock_item_id' => $item->getId()])
            ->asClass();
        self::assertCount(1, $auditRows);
        $audit = $auditRows[0];

        self::assertSame('stock_event', $audit->getCausedByType());
        self::assertSame($eventId, $audit->getCausedById());
        self::assertSame(StockLifecycleStatus::RECEIVED, $audit->getToStatus());
        self::assertSame(10, $audit->getQuantity());
        self::assertNull($audit->getFromStatus());
    }

    // ─── Replay — idempotency ────────────────────────────────────

    public function test_posted_receipt_replay_does_not_create_duplicates(): void
    {
        $warehouseId = $this->ensureWarehouse();
        $productId = $this->ensureProduct();
        $userId = $this->ensureUser();

        $eventId = $this->ensureStockEvent($warehouseId);
        $this->ensureStockMovement($eventId, $productId, $warehouseId);

        $movements = $this->movementModel
            ->all(['stock_event_id' => $eventId])
            ->asClass();

        $context = new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::RECEIPT,
            operation: 'insert',
            status: StockEventStatus::POSTED,
            warehouseId: $warehouseId,
            movements: $movements,
            performedBy: $userId,
        );

        // First projection — creates 1 item
        $first = $this->projectionService->project($context);
        self::assertSame(1, $first->itemsCreated);

        // Second projection — short-circuited by source_movement_id exists check
        $second = $this->projectionService->project($context);
        self::assertSame(0, $second->itemsCreated);
        self::assertSame(0, $second->itemsDepleted);
        self::assertSame(0, $second->itemsVoided);
        self::assertCount(0, $second->lifecycleEventIds);

        // Only one item exists
        $items = $this->itemModel
            ->all(['source_event_id' => $eventId])
            ->asClass();
        self::assertCount(1, $items);
    }
    // ─── POSTED SALE — partial FIFO depletion ──────────────────

    public function test_posted_sale_partially_depletes_oldest_lot(): void
    {
        $warehouseId = $this->ensureWarehouse();
        $productId = $this->ensureProduct();
        $userId = $this->ensureUser();

        // Seed 2 AVAILABLE items: 5 older, 10 newer
        $olderId = $this->insertStockItem([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'lifecycle_status' => 'available',
            'quantity' => 5,
            'received_at' => '2026-01-01 00:00:00',
        ]);
        $newerId = $this->insertStockItem([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'lifecycle_status' => 'available',
            'quantity' => 10,
            'received_at' => '2026-06-01 00:00:00',
        ]);

        // Event: SALE for 8 units
        $eventId = $this->ensureStockEvent($warehouseId, 2, [
            'event_type' => StockEventType::SALE->value,
            'event_status' => 'posted',
        ]);
        $movementId = $this->ensureStockMovement($eventId, $productId, $warehouseId, [
            'movement_type' => 'sale',
            'quantity' => -8,
        ]);

        $movements = $this->movementModel
            ->all(['stock_event_id' => $eventId])
            ->asClass();

        $context = new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::SALE,
            operation: 'insert',
            status: StockEventStatus::POSTED,
            warehouseId: $warehouseId,
            movements: $movements,
            performedBy: $userId,
        );

        $result = $this->projectionService->project($context);

        self::assertSame(0, $result->itemsCreated);
        self::assertSame(8, $result->itemsDepleted);
        self::assertSame(0, $result->itemsVoided);

        // Older lot fully depleted (5 units taken, status → DEPLETED)
        $older = $this->itemModel->find($olderId)->asClass();
        self::assertSame(StockLifecycleStatus::DEPLETED, $older->getLifecycleStatus());
        self::assertSame(StockDepletionReason::SALE, $older->getDepletedReason());
        self::assertSame(5, $older->getQuantity());
        self::assertSame($movementId, $older->getDepletedMovementId());

        // Newer lot partially depleted (3 of 10 taken, status stays AVAILABLE)
        $newer = $this->itemModel->find($newerId)->asClass();
        self::assertSame(StockLifecycleStatus::AVAILABLE, $newer->getLifecycleStatus());
        self::assertSame(7, $newer->getQuantity());

        // 2 audit rows: one full depletion, one partial pick
        $auditRows = $this->eventsModel
            ->all(['caused_by_id' => $eventId])
            ->asClass();
        self::assertCount(2, $auditRows);
    }

    // ─── POSTED WRITE-OFF — full depletion of a lot ────────────

    public function test_posted_write_off_depletes_full_lot(): void
    {
        $warehouseId = $this->ensureWarehouse();
        $productId = $this->ensureProduct();
        $userId = $this->ensureUser();

        $itemId = $this->insertStockItem([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'lifecycle_status' => 'available',
            'quantity' => 5,
        ]);

        $eventId = $this->ensureStockEvent($warehouseId, 3, [
            'event_type' => StockEventType::WRITE_OFF->value,
            'event_status' => 'posted',
        ]);
        $movementId = $this->ensureStockMovement($eventId, $productId, $warehouseId, [
            'movement_type' => 'write_off',
            'quantity' => -5,
        ]);

        $movements = $this->movementModel
            ->all(['stock_event_id' => $eventId])
            ->asClass();

        $context = new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::WRITE_OFF,
            operation: 'insert',
            status: StockEventStatus::POSTED,
            warehouseId: $warehouseId,
            movements: $movements,
            performedBy: $userId,
        );

        $result = $this->projectionService->project($context);

        self::assertSame(0, $result->itemsCreated);
        self::assertSame(5, $result->itemsDepleted);

        $item = $this->itemModel->find($itemId)->asClass();

        self::assertSame(StockLifecycleStatus::DEPLETED, $item->getLifecycleStatus());
        self::assertSame(StockDepletionReason::WRITE_OFF, $item->getDepletedReason());
        self::assertSame($movementId, $item->getDepletedMovementId());
    }

    // ─── POSTED ADJUSTMENT — negative = outbound ───────────────

    public function test_posted_negative_adjustment_depletes_available_stock(): void
    {
        $warehouseId = $this->ensureWarehouse();
        $productId = $this->ensureProduct();
        $userId = $this->ensureUser();

        $itemId = $this->insertStockItem([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'lifecycle_status' => 'available',
            'quantity' => 10,
        ]);

        $eventId = $this->ensureStockEvent($warehouseId, 4, [
            'event_type' => StockEventType::ADJUSTMENT->value,
            'event_status' => 'posted',
        ]);
        $this->ensureStockMovement($eventId, $productId, $warehouseId, [
            'movement_type' => 'adjustment',
            'quantity' => -3,
        ]);

        $movements = $this->movementModel
            ->all(['stock_event_id' => $eventId])
            ->asClass();

        $context = new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::ADJUSTMENT,
            operation: 'insert',
            status: StockEventStatus::POSTED,
            warehouseId: $warehouseId,
            movements: $movements,
            performedBy: $userId,
        );

        $result = $this->projectionService->project($context);

        self::assertSame(3, $result->itemsDepleted);

        $item = $this->itemModel->find($itemId)->asClass();
        self::assertSame(StockLifecycleStatus::AVAILABLE, $item->getLifecycleStatus());
        self::assertSame(7, $item->getQuantity());

        // Partial pick audit row recorded with adjustment reason
        $auditRows = $this->eventsModel
            ->all(['stock_item_id' => $itemId, 'caused_by_id' => $eventId])
            ->asClass();
        self::assertCount(1, $auditRows);
        self::assertSame('available', $auditRows[0]->getFromStatus()->value);
        self::assertSame('available', $auditRows[0]->getToStatus()->value);
        self::assertSame(3, $auditRows[0]->getQuantity());
    }

    // ─── POSTED ADJUSTMENT — positive = inbound ────────────────

    public function test_posted_positive_adjustment_creates_items(): void
    {
        $warehouseId = $this->ensureWarehouse();
        $productId = $this->ensureProduct();
        $userId = $this->ensureUser();

        $eventId = $this->ensureStockEvent($warehouseId, 5, [
            'event_type' => StockEventType::ADJUSTMENT->value,
            'event_status' => 'posted',
        ]);
        $this->ensureStockMovement($eventId, $productId, $warehouseId, [
            'movement_type' => 'adjustment',
            'quantity' => 4,
        ]);

        $movements = $this->movementModel
            ->all(['stock_event_id' => $eventId])
            ->asClass();

        $context = new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::ADJUSTMENT,
            operation: 'insert',
            status: StockEventStatus::POSTED,
            warehouseId: $warehouseId,
            movements: $movements,
            performedBy: $userId,
        );

        $result = $this->projectionService->project($context);

        self::assertSame(1, $result->itemsCreated);

        $items = $this->itemModel
            ->all(['source_event_id' => $eventId])
            ->asClass();
        self::assertCount(1, $items);
        self::assertSame(StockLifecycleStatus::RECEIVED, $items[0]->getLifecycleStatus());
        self::assertSame(4, $items[0]->getQuantity());
    }

    // ─── CANCELLED — void created items ────────────────────────

    public function test_cancelled_receipt_voids_created_items(): void
    {
        $warehouseId = $this->ensureWarehouse();
        $productId = $this->ensureProduct();
        $userId = $this->ensureUser();

        // 1. POSTED RECEIPT — creates 1 item in RECEIVED
        $eventId = $this->ensureStockEvent($warehouseId);
        $this->ensureStockMovement($eventId, $productId, $warehouseId);

        $movements = $this->movementModel
            ->all(['stock_event_id' => $eventId])
            ->asClass();

        $postedContext = new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::RECEIPT,
            operation: 'insert',
            status: StockEventStatus::POSTED,
            warehouseId: $warehouseId,
            movements: $movements,
            performedBy: $userId,
        );
        $postedResult = $this->projectionService->project($postedContext);
        self::assertSame(1, $postedResult->itemsCreated);

        $items = $this->itemModel
            ->all(['source_event_id' => $eventId])
            ->asClass();
        self::assertCount(1, $items);
        $createdItemId = $items[0]->getId();
        self::assertSame(StockLifecycleStatus::RECEIVED, $items[0]->getLifecycleStatus());

        // 2. CANCELLED — voids the created item
        $cancelContext = new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::RECEIPT,
            operation: 'update',
            status: StockEventStatus::CANCELLED,
            warehouseId: $warehouseId,
            movements: [],   // cancellation doesn't need movements
            performedBy: $userId,
        );
        $cancelResult = $this->projectionService->project($cancelContext);

        self::assertSame(0, $cancelResult->itemsCreated);
        self::assertSame(0, $cancelResult->itemsDepleted);
        self::assertSame(1, $cancelResult->itemsVoided);
        self::assertCount(1, $cancelResult->lifecycleEventIds);

        // Created item is now DEPLETED with reason=event_cancelled
        $this->itemModel->clearIdentityMap($createdItemId);
        $voided = $this->itemModel->find($createdItemId)->asClass();
        self::assertSame(StockLifecycleStatus::DEPLETED, $voided->getLifecycleStatus());
        self::assertSame(StockDepletionReason::EVENT_CANCELLED, $voided->getDepletedReason());
        self::assertSame($voided->getSourceMovementId(), $voided->getDepletedMovementId());
    }
    // ─── CANCELLED — restore depleted items ────────────────────

    public function test_cancelled_sale_restores_new_item(): void
    {
        $warehouseId = $this->ensureWarehouse();
        $productId = $this->ensureProduct();
        $userId = $this->ensureUser();

        // 1. Seed an AVAILABLE item (5 units), not tied to the sale event
        $seededItemId = $this->insertStockItem([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'lifecycle_status' => 'available',
            'quantity' => 5,
        ]);

        // 2. POSTED SALE — depletes all 5 units
        $eventId = $this->ensureStockEvent($warehouseId, 2, [
            'event_type' => StockEventType::SALE->value,
            'event_status' => 'posted',
        ]);
        $this->ensureStockMovement($eventId, $productId, $warehouseId, [
            'movement_type' => 'sale',
            'quantity' => -5,
        ]);

        $movements = $this->movementModel
            ->all(['stock_event_id' => $eventId])
            ->asClass();

        $postedContext = new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::SALE,
            operation: 'insert',
            status: StockEventStatus::POSTED,
            warehouseId: $warehouseId,
            movements: $movements,
            performedBy: $userId,
        );
        $postedResult = $this->projectionService->project($postedContext);
        self::assertSame(5, $postedResult->itemsDepleted);

        $this->itemModel->clearIdentityMap($seededItemId);
        $depleted = $this->itemModel->find($seededItemId)->asClass();
        self::assertSame(StockLifecycleStatus::DEPLETED, $depleted->getLifecycleStatus());

        // 3. CANCELLED — restores the depleted item as a NEW RECEIVED row
        $cancelContext = new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::SALE,
            operation: 'update',
            status: StockEventStatus::CANCELLED,
            warehouseId: $warehouseId,
            movements: [],
            performedBy: $userId,
        );
        $cancelResult = $this->projectionService->project($cancelContext);

        self::assertSame(0, $cancelResult->itemsCreated);
        self::assertSame(0, $cancelResult->itemsDepleted);
        self::assertSame(1, $cancelResult->itemsVoided);

        // Original item stays DEPLETED (append-only audit)
        $this->itemModel->clearIdentityMap($seededItemId);
        $original = $this->itemModel->find($seededItemId)->asClass();
        self::assertSame(StockLifecycleStatus::DEPLETED, $original->getLifecycleStatus());

        // A NEW item exists, linked via restored_from_item_id
        $restored = $this->itemModel
            ->all(['restored_from_item_id' => $seededItemId])
            ->asClass();
        self::assertCount(1, $restored);
        $restoredItem = $restored[0];
        self::assertSame(StockLifecycleStatus::RECEIVED, $restoredItem->getLifecycleStatus());
        self::assertSame(5, $restoredItem->getQuantity());

        // Lot number uses the restore format: L-{Ymd}-{movementId}-R{eventId}
        $lotGenerator = $this->app->get(StockLotNumberGenerator::class);
        $sourceMovement = $this->movementModel->find($original->getSourceMovementId())->asClass();
        $expectedLot = $lotGenerator->generateForRestore($sourceMovement, $eventId);
        self::assertSame($expectedLot, $restoredItem->getLotNumber());
    }
    // ─── CANCELLED — idempotent replay ─────────────────────────

    public function test_cancelled_event_replay_does_not_duplicate_restores(): void
    {
        $warehouseId = $this->ensureWarehouse();
        $productId = $this->ensureProduct();
        $userId = $this->ensureUser();

        $seededItemId = $this->insertStockItem([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'lifecycle_status' => 'available',
            'quantity' => 3,
        ]);

        $eventId = $this->ensureStockEvent($warehouseId, 2, [
            'event_type' => StockEventType::SALE->value,
            'event_status' => 'posted',
        ]);
        $this->ensureStockMovement($eventId, $productId, $warehouseId, [
            'movement_type' => 'sale',
            'quantity' => -3,
        ]);

        $movements = $this->movementModel
            ->all(['stock_event_id' => $eventId])
            ->asClass();

        // Post the sale
        $this->projectionService->project(new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::SALE,
            operation: 'insert',
            status: StockEventStatus::POSTED,
            warehouseId: $warehouseId,
            movements: $movements,
            performedBy: $userId,
        ));

        $cancelContext = new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::SALE,
            operation: 'update',
            status: StockEventStatus::CANCELLED,
            warehouseId: $warehouseId,
            movements: [],
            performedBy: $userId,
        );

        // First cancel — restores 1 item
        $first = $this->projectionService->project($cancelContext);
        self::assertSame(1, $first->itemsVoided);

        $restoredAfterFirst = $this->itemModel
            ->all(['restored_from_item_id' => $seededItemId])
            ->asClass();
        self::assertCount(1, $restoredAfterFirst);

        // Second cancel — must be idempotent, no duplicates
        $second = $this->projectionService->project($cancelContext);
        self::assertSame(0, $second->itemsVoided);

        $restoredAfterSecond = $this->itemModel
            ->all(['restored_from_item_id' => $seededItemId])
            ->asClass();
        self::assertCount(1, $restoredAfterSecond);
    }
    // ─── CANCELLED — event with no items projected ─────────────

    public function test_cancelled_event_with_no_items_returns_empty_result(): void
    {
        $warehouseId = $this->ensureWarehouse();
        $userId = $this->ensureUser();

        // Create an event, but don't create any items
        $eventId = $this->ensureStockEvent($warehouseId);

        $context = new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::RECEIPT,
            operation: 'update',
            status: StockEventStatus::CANCELLED,
            warehouseId: $warehouseId,
            movements: [],
            performedBy: $userId,
        );

        $result = $this->projectionService->project($context);

        self::assertSame(0, $result->itemsCreated);
        self::assertSame(0, $result->itemsDepleted);
        self::assertSame(0, $result->itemsVoided);
        self::assertCount(0, $result->lifecycleEventIds);
        self::assertFalse($result->hasChanges());
    }
    // ─── POSTED TRANSFER — guard for malformed transfers ───────

    public function test_posted_transfer_with_zero_quantity_throws(): void
    {
        $warehouseId = $this->ensureWarehouse();
        $productId = $this->ensureProduct();
        $userId = $this->ensureUser();

        $eventId = $this->ensureStockEvent($warehouseId, 2, [
            'event_type' => StockEventType::TRANSFER->value,
            'event_status' => 'posted',
        ]);
        $this->ensureStockMovement($eventId, $productId, $warehouseId, [
            'movement_type' => 'transfer',
            'quantity' => 0,
        ]);

        $movements = $this->movementModel
            ->all(['stock_event_id' => $eventId])
            ->asClass();

        $context = new StockItemProjectionContext(
            eventId: $eventId,
            eventType: StockEventType::TRANSFER,
            operation: 'insert',
            status: StockEventStatus::POSTED,
            warehouseId: $warehouseId,
            movements: $movements,
            performedBy: $userId,
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/zero quantity/');

        $this->projectionService->project($context);
    }
}