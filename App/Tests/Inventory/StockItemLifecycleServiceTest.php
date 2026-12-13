<?php

declare(strict_types=1);

final class StockItemLifecycleServiceTest extends DatabaseTestCase
{
    private StockItemLifecycleService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->get(StockItemLifecycleService::class);
    }

    // ── transition(): happy path ────────────────────────────────

    public function test_transition_persists_event_and_updates_item(): void
    {
        $itemId = $this->insertStockItem([
            'lifecycle_status' => 'received',
            'quantity' => 10,
        ]);
        $item = $this->itemModel->find($itemId)->asClass();

        $event = $this->service->transition(
            item:         $item,
            to:           StockLifecycleStatus::AVAILABLE,
            causedByType: 'quality_inspection',
            causedById:   45,
            note:         'QC passed',
        );
        self::assertSame(StockLifecycleStatus::AVAILABLE, $item->getLifecycleStatus());
        self::assertSame(StockLifecycleStatus::RECEIVED, $event->getFromStatus());
        self::assertSame(StockLifecycleStatus::AVAILABLE, $event->getToStatus());
        self::assertSame(10, $event->getQuantity());
        self::assertSame('quality_inspection', $event->getCausedByType());
        self::assertSame(45, $event->getCausedById());

        $reloaded = $this->itemModel->find($itemId)->asClass();
        self::assertSame(StockLifecycleStatus::AVAILABLE, $reloaded->getLifecycleStatus());
    }

    // ── transition(): DEPLETED guards ───────────────────────────

    public function test_depleted_transition_requires_depleted_reason(): void
    {
        $itemId = $this->insertStockItem(['lifecycle_status' => 'available', 'quantity' => 10]);
        $item = $this->itemModel->find($itemId)->asClass();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/requires a depletedReason/');

        $this->service->transition(
            item:                 $item,
            to:                   StockLifecycleStatus::DEPLETED,
            causedByType:         'stock_event',
            causedById:           1,
            depletedByMovementId: $item->getSourceMovementId(),
        );
    }

    public function test_depleted_transition_requires_depleted_by_movement(): void
    {
        $itemId = $this->insertStockItem(['lifecycle_status' => 'available', 'quantity' => 10]);
        $item = $this->itemModel->find($itemId)->asClass();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/requires a depletedByMovementId/');

        $this->service->transition(
            item:           $item,
            to:             StockLifecycleStatus::DEPLETED,
            causedByType:   'stock_event',
            causedById:     1,
            depletedReason: StockDepletionReason::SALE,
        );
    }

    public function test_depleted_transition_writes_depleted_fields(): void
    {
        $itemId = $this->insertStockItem(['lifecycle_status' => 'available', 'quantity' => 10]);
        $item = $this->itemModel->find($itemId)->asClass();

        $this->service->transition(
            item:                 $item,
            to:                   StockLifecycleStatus::DEPLETED,
            causedByType:         'stock_event',
            causedById:           1,
            quantity:             10,
            depletedReason:       StockDepletionReason::SALE,
            depletedByMovementId: $item->getSourceMovementId(),
        );

        $reloaded = $this->itemModel->find($itemId)->asClass();
        self::assertSame(StockLifecycleStatus::DEPLETED, $reloaded->getLifecycleStatus());
        self::assertSame(StockDepletionReason::SALE, $reloaded->getDepletedReason());
        self::assertSame($item->getSourceMovementId(), $reloaded->getDepletedMovementId());
        self::assertNotNull($reloaded->getDepletedAt());
    }

    public function test_depleted_reason_rejected_on_non_depleted_transition(): void
    {
        $itemId = $this->insertStockItem(['lifecycle_status' => 'received', 'quantity' => 10]);
        $item = $this->itemModel->find($itemId)->asClass();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/only valid when target is DEPLETED/');

        $this->service->transition(
            item:           $item,
            to:             StockLifecycleStatus::AVAILABLE,
            causedByType:   'quality_inspection',
            depletedReason: StockDepletionReason::SALE,
        );
    }

    public function test_illegal_transition_throws(): void
    {
        $itemId = $this->insertStockItem([
            'lifecycle_status' => 'depleted',
            'quantity' => 10,
            'depleted_at' => '2026-01-01 00:00:00',
            'depleted_movement_id' => 1,
            'depleted_reason' => 'sale',
        ]);
        $item = $this->itemModel->find($itemId)->asClass();

        $this->expectException(DomainException::class);
        $this->service->transition(
            item:         $item,
            to:           StockLifecycleStatus::AVAILABLE,
            causedByType: 'quality_inspection',
        );
    }

    public function test_self_transition_throws(): void
    {
        $itemId = $this->insertStockItem(['lifecycle_status' => 'received', 'quantity' => 10]);
        $item = $this->itemModel->find($itemId)->asClass();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/current status/');

        $this->service->transition(
            item:         $item,
            to:           StockLifecycleStatus::RECEIVED,
            causedByType: 'quality_inspection',
        );
    }

    // ── adjustQuantity() ────────────────────────────────────────

    public function test_adjust_quantity_shrinks_without_status_change(): void
    {
        $itemId = $this->insertStockItem(['lifecycle_status' => 'available', 'quantity' => 10]);
        $item = $this->itemModel->find($itemId)->asClass();

        $event = $this->service->adjustQuantity(
            item:           $item,
            newQuantity:    7,
            causedByType:   'stock_event',
            causedById:     1,
            note:           'Partial pick',
            depletedReason: StockDepletionReason::SALE,
        );

        self::assertSame(7, $item->getQuantity());
        self::assertSame(StockLifecycleStatus::AVAILABLE, $item->getLifecycleStatus());
        self::assertSame(3, $event->getQuantity());
        self::assertSame(StockLifecycleStatus::AVAILABLE, $event->getFromStatus());
        self::assertSame(StockLifecycleStatus::AVAILABLE, $event->getToStatus());

        $reloaded = $this->itemModel->find($itemId)->asClass();
        self::assertSame(7, $reloaded->getQuantity());
        self::assertSame(StockLifecycleStatus::AVAILABLE, $reloaded->getLifecycleStatus());
    }

    public function test_adjust_quantity_rejects_non_reducing_value(): void
    {
        $itemId = $this->insertStockItem(['lifecycle_status' => 'available', 'quantity' => 10]);
        $item = $this->itemModel->find($itemId)->asClass();

        $this->expectException(DomainException::class);
        $this->service->adjustQuantity(
            item:         $item,
            newQuantity:  10,
            causedByType: 'stock_event',
        );
    }

    public function test_adjust_quantity_rejects_zero(): void
    {
        $itemId = $this->insertStockItem(['lifecycle_status' => 'available', 'quantity' => 10]);
        $item = $this->itemModel->find($itemId)->asClass();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/at zero/');
        $this->service->adjustQuantity(
            item:         $item,
            newQuantity:  0,
            causedByType: 'stock_event',
        );
    }
}