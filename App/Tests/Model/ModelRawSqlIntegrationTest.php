<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ModelRawSqlIntegrationTest extends TestCase
{
    private StockItemModel $testModel;

    protected function setUp(): void
    {
        $container = App::getInstance();
        $this->testModel = $container->get(StockItemModel::class);
    }

    public function test_select_single_row_as_array_and_as_class_uses_cache(): void
    {
        $results = $this->testModel->raw('SELECT * FROM stock_item WHERE id = 10');

        $arrayRow = $results->first()->asArray();
        $entity = $results->first()->asClass();

        self::assertIsArray($arrayRow);
        self::assertSame(10, (int) ($arrayRow['id'] ?? 0));

        self::assertInstanceOf(StockItem::class, $entity);
        self::assertSame(10, $entity->getId());
        self::assertSame(36, $entity->getProductId());
        self::assertSame(6, $entity->getWarehouseId());
    }

    public function test_insert_returning_hydrates_entities_and_preserves_array_rows(): void
    {
        $results = $this->testModel->raw(
            "INSERT INTO stock_item (product_id, warehouse_id, item_condition, tracking_mode, lifecycle_status, quantity, source_movement_id, source_event_id, received_at)
             VALUES (36, 6, 'New', 'lot', 'received', 50, 21, 34, '2026-01-01 00:00:00')
             RETURNING *",
        );

        $entities = $results->asClass();
        $arrays = $results->asArray();

        self::assertIsArray($entities);
        self::assertNotEmpty($entities);
        self::assertInstanceOf(StockItem::class, $entities[0]);
        self::assertSame(50, $entities[0]->getQuantity());
        self::assertSame(21, $entities[0]->getSourceMovementId());
        self::assertSame(34, $entities[0]->getSourceEventId());

        self::assertIsArray($arrays);
        self::assertCount(count($entities), $arrays);
        self::assertSame(50, (int) ($arrays[0]['quantity'] ?? 0));
    }

    public function test_empty_result_set_returns_zero_count_empty_array_and_null_entity(): void
    {
        $results = $this->testModel->raw('SELECT * FROM stock_item WHERE id = 999999');

        $count = $results->count();
        $allArr = $results->asArray();
        $firstEnt = $results->first()->asClass();

        self::assertSame(0, $count);
        self::assertSame([], $allArr);
        self::assertNull($firstEnt);
    }
}