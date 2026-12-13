<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class StockMovementClassifierTest extends TestCase
{
    private StockMovementClassifier $classifier;

    protected function setUp(): void
    {
        $this->classifier = new StockMovementClassifier();
    }

    // ─── Empty and trivial cases ─────────────────────────────────

    public function test_empty_incoming_and_empty_existing(): void
    {
        $result = $this->classifier->classify([], []);

        $this->assertTrue($result->isEmpty());
        $this->assertSame(0, $result->insertCount());
        $this->assertSame(0, $result->updateCount());
        $this->assertSame(0, $result->deleteCount());
    }

    public function test_empty_incoming_with_existing_produces_deletes(): void
    {
        $result = $this->classifier->classify(
            incoming: [],
            existing: [
                30 => $this->movement(30, productId: 10, variantId: null, qty: 5, condition: 'new'),
                31 => $this->movement(31, productId: 11, variantId: null, qty: 3, condition: 'used'),
            ],
        );

        $this->assertSame([], $result->toInsert);
        $this->assertSame([], $result->toUpdate);
        $this->assertSame([30, 31], $result->toDeleteIds);
    }

    public function test_incoming_with_no_existing_produces_inserts(): void
    {
        $result = $this->classifier->classify(
            incoming: [
                $this->row(productId: 10, qty: 5, condition: 'new'),
                $this->row(productId: 11, qty: 3, condition: 'used'),
            ],
            existing: [],
        );

        $this->assertCount(2, $result->toInsert);
        $this->assertSame([], $result->toUpdate);
        $this->assertSame([], $result->toDeleteIds);
    }

    // ─── Insert cases ────────────────────────────────────────────

    public function test_row_without_id_is_an_insert(): void
    {
        $result = $this->classifier->classify(
            incoming: [
                ['id' => null, 'product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => StockItemCondition::NEW->value],
            ],
            existing: [],
        );

        $this->assertCount(1, $result->toInsert);
        $this->assertNull($result->toInsert[0]['id']);
        $this->assertSame([], $result->toUpdate);
        $this->assertSame([], $result->toDeleteIds);
    }

    // ─── Update cases ────────────────────────────────────────────

    public function test_quantity_change_triggers_update(): void
    {
        $existing = [30 => $this->movement(30, 10, null, 5, 'new')];

        $result = $this->classifier->classify(
            incoming: [
                ['id' => 30, 'product_id' => 10, 'variant_id' => null, 'quantity' => 8, 'item_condition' => StockItemCondition::NEW->value],
            ],
            existing: $existing,
        );

        $this->assertSame([], $result->toInsert);
        $this->assertCount(1, $result->toUpdate);
        $this->assertSame(30, $result->toUpdate[0]['id']);
        $this->assertSame([], $result->toDeleteIds);
    }

    public function test_product_change_triggers_update(): void
    {
        $existing = [30 => $this->movement(30, productId: 10, variantId: null, qty: 5, condition: 'new')];

        $result = $this->classifier->classify(
            incoming: [
                ['id' => 30, 'product_id' => 11, 'variant_id' => null, 'quantity' => 5, 'item_condition' => StockItemCondition::NEW->value],
            ],
            existing: $existing,
        );

        $this->assertCount(1, $result->toUpdate);
    }

    public function test_variant_change_triggers_update(): void
    {
        $existing = [30 => $this->movement(30, productId: 10, variantId: null, qty: 5, condition: 'new')];

        $result = $this->classifier->classify(
            incoming: [
                ['id' => 30, 'product_id' => 10, 'variant_id' => 20, 'quantity' => 5, 'item_condition' => StockItemCondition::NEW->value],
            ],
            existing: $existing,
        );

        $this->assertCount(1, $result->toUpdate);
    }

    public function test_item_condition_change_triggers_update(): void
    {
        $existing = [30 => $this->movement(30, productId: 10, variantId: null, qty: 5, condition: 'new')];

        $result = $this->classifier->classify(
            incoming: [
                ['id' => 30, 'product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => 'used'],
            ],
            existing: $existing,
        );

        $this->assertCount(1, $result->toUpdate);
    }

    public function test_unchanged_row_is_neither_insert_nor_update(): void
    {
        $existing = [30 => $this->movement(30, productId: 10, variantId: 20, qty: 5, condition: 'new')];

        $result = $this->classifier->classify(
            incoming: [
                ['id' => 30, 'product_id' => 10, 'variant_id' => 20, 'quantity' => 5, 'item_condition' => StockItemCondition::NEW->value],
            ],
            existing: $existing,
        );

        $this->assertSame([], $result->toInsert);
        $this->assertSame([], $result->toUpdate);
        $this->assertSame([], $result->toDeleteIds);
    }

    // ─── Delete cases ────────────────────────────────────────────

    public function test_existing_id_not_in_incoming_is_deleted(): void
    {
        $existing = [
            30 => $this->movement(30, 10, null, 5, StockItemCondition::NEW->value),
            31 => $this->movement(31, 11, null, 3, StockItemCondition::USED->value),
        ];

        // Only 30 survives.
        $result = $this->classifier->classify(
            incoming: [
                ['id' => 30, 'product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => StockItemCondition::NEW->value],
            ],
            existing: $existing,
        );

        $this->assertSame([], $result->toInsert);
        $this->assertSame([], $result->toUpdate);
        $this->assertSame([31], $result->toDeleteIds);
    }

    public function test_unchanged_row_is_not_deleted(): void
    {
        // Regression guard: an unchanged row must be counted as "surviving",
        // not as orphaned. Otherwise a save with no changes would delete
        // every movement.
        $existing = [30 => $this->movement(30, 10, null, 5, StockItemCondition::NEW->value)];

        $result = $this->classifier->classify(
            incoming: [
                ['id' => 30, 'product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => StockItemCondition::NEW->value],
            ],
            existing: $existing,
        );

        $this->assertSame([], $result->toDeleteIds);
    }

    // ─── Mixed scenarios ─────────────────────────────────────────

    public function test_mixed_insert_update_delete(): void
    {
        $existing = [
            30 => $this->movement(30, 10, null, 5, StockItemCondition::NEW->value),
            31 => $this->movement(31, 11, null, 3, StockItemCondition::USED->value),
            32 => $this->movement(32, 12, null, 2, StockItemCondition::NEW->value),
        ];

        $result = $this->classifier->classify(
            incoming: [
                // new
                ['id' => null, 'product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => StockItemCondition::NEW->value],
                // update: quantity changed
                ['id' => 31, 'product_id' => 11, 'variant_id' => null, 'quantity' => 6, 'item_condition' => StockItemCondition::USED->value],
                // unchanged: id 32 survives but is not updated
                ['id' => 32, 'product_id' => 12, 'variant_id' => null, 'quantity' => 2, 'item_condition' => StockItemCondition::NEW->value],
                // id 30 not present → delete
            ],
            existing: $existing,
        );

        $this->assertCount(1, $result->toInsert);
        $this->assertCount(1, $result->toUpdate);
        $this->assertSame(31, $result->toUpdate[0]['id']);
        $this->assertSame([30], $result->toDeleteIds);
    }

    public function test_all_rows_deleted(): void
    {
        $existing = [
            30 => $this->movement(30, 10, null, 5, StockItemCondition::NEW->value),
            31 => $this->movement(31, 11, null, 3, StockItemCondition::USED->value),
        ];

        $result = $this->classifier->classify(incoming: [], existing: $existing);

        $this->assertSame([], $result->toInsert);
        $this->assertSame([], $result->toUpdate);
        $this->assertSame([30, 31], $result->toDeleteIds);
    }

    // ─── Error case ──────────────────────────────────────────────

    public function test_throws_when_incoming_id_is_not_in_existing(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Movement id 99 in payload does not exist');

        $this->classifier->classify(
            incoming: [
                ['id' => 99, 'product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => StockItemCondition::NEW->value],
            ],
            existing: [30 => $this->movement(30, 10, null, 5, StockItemCondition::NEW->value)],
        );
    }

    // ─── Helpers ─────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    private function row(
        int $productId,
        int $qty,
        string $condition,
        ?int $id = null,
        ?int $variantId = null,
    ): array {
        return [
            'id' => $id,
            'product_id' => $productId,
            'variant_id' => $variantId,
            'quantity' => $qty,
            'item_condition' => StockItemCondition::from(ucfirst(strtolower($condition)))->value,
        ];
    }

    private function movement(
        int $id,
        int $productId,
        ?int $variantId,
        int $qty,
        string $condition,
    ): StockMovement {
        $m = $this->createMock(StockMovement::class);
        $m->method('getId')->willReturn($id);
        $m->method('getProductId')->willReturn($productId);
        $m->method('getVariantId')->willReturn($variantId);
        $m->method('getQuantity')->willReturn($qty);
        $m->method('getItemCondition')->willReturn(StockItemCondition::from(ucfirst(strtolower($condition))));
        return $m;
    }
}