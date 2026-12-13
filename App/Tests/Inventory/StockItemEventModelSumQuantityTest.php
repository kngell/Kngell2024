<?php

declare(strict_types=1);

final class StockItemEventModelSumQuantityTest extends DatabaseTestCase
{
    private StockItemEventModel $events;

    protected function setUp(): void
    {
        parent::setUp();
        $this->events = $this->app->get(StockItemEventModel::class);
    }

    public function test_returns_zero_when_no_rows_match(): void
    {
        self::assertSame(0, $this->events->sumQuantity(['caused_by_id' => 999_999]));
    }

    public function test_sums_matching_rows(): void
    {
        $itemId1 = $this->insertStockEventRow(qty: 3, causedById: 77);
        $this->insertStockEventRow(qty: 5, causedById: 77, itemId: $itemId1);
        $this->insertStockEventRow(qty: 9, causedById: 77);
        $this->insertStockEventRow(qty: 4, causedById: 88);

        self::assertSame(17, $this->events->sumQuantity([
            'caused_by_type' => 'stock_event',
            'caused_by_id' => 77,
        ]));

        self::assertSame(8, $this->events->sumQuantity([
            'caused_by_type' => 'stock_event',
            'caused_by_id' => 77,
            'stock_item_id' => $itemId1,
        ]));

        self::assertSame(4, $this->events->sumQuantity([
            'caused_by_type' => 'stock_event',
            'caused_by_id' => 88,
        ]));
    }

    public function test_sums_across_multiple_item_ids(): void
    {
        $itemId1 = $this->insertStockEventRow(qty: 2, causedById: 77);
        $itemId2 = $this->insertStockEventRow(qty: 3, causedById: 77);
        $itemId3 = $this->insertStockEventRow(qty: 4, causedById: 77);

        self::assertSame(9, $this->events->sumQuantity([
            'caused_by_type' => 'stock_event',
            'caused_by_id' => 77,
            'stock_item_id' => [$itemId1, $itemId2, $itemId3],
        ]));
    }

    public function test_insert_stock_item_respects_lifecycle_status_override(): void
    {
        $itemId = $this->insertStockItem(['lifecycle_status' => 'available', 'quantity' => 10]);
        $item = $this->itemModel->find($itemId)->asClass();
        self::assertSame(StockLifecycleStatus::AVAILABLE, $item->getLifecycleStatus());
    }

    /**
     * @return int  the stock_item_id used in the event row
     */
    private function insertStockEventRow(int $qty, int $causedById, ?int $itemId = null): int
    {
        $itemId ??= $this->insertStockItem(['quantity' => 1]);

        $save = $this->events->save([
            'stock_item_id' => $itemId,
            'from_status' => 'available',
            'to_status' => 'available',
            'quantity' => $qty,
            'occurred_at' => '2026-01-01 00:00:00',
            'caused_by_type' => 'stock_event',
            'caused_by_id' => $causedById,
        ]);

        if (!$save->isSuccess()) {
            throw new RuntimeException('Failed to insert stock_item_event.');
        }

        return $itemId;
    }
}