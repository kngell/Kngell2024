<?php

declare(strict_types=1);

final class StockItemModelReserveFifoTest extends DatabaseTestCase
{
    public function test_returns_oldest_available_first(): void
    {
        $olderId = $this->insertStockItem([
            'lifecycle_status' => 'available',
            'quantity' => 5,
            'received_at' => '2026-01-01 00:00:00',
        ]);
        $newerId = $this->insertStockItem([
            'lifecycle_status' => 'available',
            'quantity' => 10,
            'received_at' => '2026-06-01 00:00:00',
        ]);

        $picked = $this->itemModel->reserveFifo(
            productId:   1,
            variantId:   null,
            warehouseId: 1,
            condition:   StockItemCondition::from('New'),
            quantity:    8,
        );

        self::assertCount(2, $picked);
        self::assertSame($olderId, $picked[0]['item']->getId());
        self::assertSame(5, $picked[0]['take']);
        self::assertSame($newerId, $picked[1]['item']->getId());
        self::assertSame(3, $picked[1]['take']);
    }

    public function test_filters_by_warehouse(): void
    {
        $warehouse1Id = $this->insertStockItem([
            'lifecycle_status' => 'available',
            'quantity' => 5,
            'warehouse_id' => 1,
        ]);
        $this->insertStockItem([
            'lifecycle_status' => 'available',
            'quantity' => 10,
            'warehouse_id' => 2,
        ]);

        $picked = $this->itemModel->reserveFifo(
            productId:   1,
            variantId:   null,
            warehouseId: 1,
            condition:   StockItemCondition::from('New'),
            quantity:    3,
        );

        self::assertCount(1, $picked);
        self::assertSame($warehouse1Id, $picked[0]['item']->getId());
        self::assertSame(3, $picked[0]['take']);
    }

    public function test_filters_by_available_status(): void
    {
        $this->insertStockItem([
            'lifecycle_status' => 'received',
            'quantity' => 100,
        ]);
        $availableId = $this->insertStockItem([
            'lifecycle_status' => 'available',
            'quantity' => 5,
        ]);

        $picked = $this->itemModel->reserveFifo(
            productId:   1,
            variantId:   null,
            warehouseId: 1,
            condition:   StockItemCondition::from('New'),
            quantity:    3,
        );

        self::assertCount(1, $picked);
        self::assertSame($availableId, $picked[0]['item']->getId());
    }

    public function test_throws_when_insufficient_stock(): void
    {
        $this->insertStockItem([
            'lifecycle_status' => 'available',
            'quantity' => 2,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/Insufficient AVAILABLE stock/');

        $this->itemModel->reserveFifo(
            productId:   1,
            variantId:   null,
            warehouseId: 1,
            condition:   StockItemCondition::from('New'),
            quantity:    5,
        );
    }

    public function test_throws_when_no_stock(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/No AVAILABLE stock/');

        $this->itemModel->reserveFifo(
            productId:   1,
            variantId:   null,
            warehouseId: 1,
            condition:   StockItemCondition::from('New'),
            quantity:    5,
        );
    }
}