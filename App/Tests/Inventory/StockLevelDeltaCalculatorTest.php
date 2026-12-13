<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class StockLevelDeltaCalculatorTest extends TestCase
{
    private StockLevelDeltaCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new StockLevelDeltaCalculator();
    }

    // ─── Empty input ─────────────────────────────────────────────

    public function test_all_empty_returns_empty(): void
    {
        $net = $this->calculator->compute(
            existing: [],
            toUpdate: [],
            toInsert: [],
            toDeleteIds: [],
            movementType: MovementType::PURCHASE,
        );

        $this->assertSame([], $net);
    }

    // ─── Insert cases ────────────────────────────────────────────

    public function test_single_insert_produces_positive_delta(): void
    {
        $net = $this->calculator->compute(
            existing: [],
            toUpdate: [],
            toInsert: [$this->row(productId: 10, qty: 5)],
            toDeleteIds: [],
            movementType: MovementType::PURCHASE,
        );
        $this->assertSame(['10::7' => 5], $net);
    }

    public function test_two_inserts_on_same_tuple_are_summed(): void
    {
        $net = $this->calculator->compute(
            existing: [],
            toUpdate: [],
            toInsert: [
                $this->row(productId: 10, qty: 5),
                $this->row(productId: 10, qty: 3),
            ],
            toDeleteIds: [],
            movementType: MovementType::PURCHASE,
        );

        $this->assertSame(['10::7' => 8], $net);
    }

    public function test_inserts_on_different_tuples_are_separate(): void
    {
        $net = $this->calculator->compute(
            existing: [],
            toUpdate: [],
            toInsert: [
                $this->row(productId: 10, variantId: 20, qty: 5),
                $this->row(productId: 10, variantId: null, qty: 3),
            ],
            toDeleteIds: [],
            movementType: MovementType::PURCHASE,
        );

        $this->assertSame([
            '10:20:7' => 5,
            '10::7' => 3,
        ], $net);
    }

    // ─── Update cases ────────────────────────────────────────────

    public function test_update_reverses_old_then_applies_new(): void
    {
        $net = $this->calculator->compute(
            existing: [
                30 => $this->movement(id: 30, productId: 10, qty: 5),
            ],
            toUpdate: [
                $this->row(id: 30, productId: 10, qty: 8),
            ],
            toInsert: [],
            toDeleteIds: [],
            movementType: MovementType::PURCHASE,
        );

        // -5 (reverse) + 8 (apply) = +3
        $this->assertSame(['10::7' => 3], $net);
    }

    public function test_update_to_smaller_quantity_is_negative(): void
    {
        $net = $this->calculator->compute(
            existing: [
                30 => $this->movement(id: 30, productId: 10, qty: 10),
            ],
            toUpdate: [
                $this->row(id: 30, productId: 10, qty: 4),
            ],
            toInsert: [],
            toDeleteIds: [],
            movementType: MovementType::PURCHASE,
        );

        $this->assertSame(['10::7' => -6], $net);
    }

    public function test_update_moving_product_reverses_old_tuple_and_applies_new(): void
    {
        $net = $this->calculator->compute(
            existing: [
                30 => $this->movement(id: 30, productId: 10, qty: 5),
            ],
            toUpdate: [
                $this->row(id: 30, productId: 11, qty: 5),
            ],
            toInsert: [],
            toDeleteIds: [],
            movementType: MovementType::PURCHASE,
        );

        $this->assertSame([
            '10::7' => -5,
            '11::7' => 5,
        ], $net);
    }

    public function test_update_moving_variant_reverses_old_tuple_and_applies_new(): void
    {
        $net = $this->calculator->compute(
            existing: [
                30 => $this->movement(id: 30, productId: 10, variantId: 20, qty: 5),
            ],
            toUpdate: [
                $this->row(id: 30, productId: 10, variantId: 21, qty: 5),
            ],
            toInsert: [],
            toDeleteIds: [],
            movementType: MovementType::PURCHASE,
        );

        $this->assertSame([
            '10:20:7' => -5,
            '10:21:7' => 5,
        ], $net);
    }

    public function test_update_with_no_change_produces_zero_delta(): void
    {
        $net = $this->calculator->compute(
            existing: [
                30 => $this->movement(id: 30, productId: 10, qty: 5),
            ],
            toUpdate: [
                $this->row(id: 30, productId: 10, qty: 5),
            ],
            toInsert: [],
            toDeleteIds: [],
            movementType: MovementType::PURCHASE,
        );

        // -5 + 5 = 0 → filtered out
        $this->assertSame([], $net);
    }

    // ─── Delete cases ────────────────────────────────────────────

    public function test_delete_reverses_old_contribution(): void
    {
        $net = $this->calculator->compute(
            existing: [
                30 => $this->movement(id: 30, productId: 10, qty: 5),
            ],
            toUpdate: [],
            toInsert: [],
            toDeleteIds: [30],
            movementType: MovementType::PURCHASE,
        );

        $this->assertSame(['10::7' => -5], $net);
    }

    public function test_delete_of_unknown_id_is_ignored(): void
    {
        // The classifier would normally prevent this, but the calculator
        // should not blow up if given an id that isn't in $existing.
        $net = $this->calculator->compute(
            existing: [
                30 => $this->movement(id: 30, productId: 10, qty: 5),
            ],
            toUpdate: [],
            toInsert: [],
            toDeleteIds: [999],
            movementType: MovementType::PURCHASE,
        );

        $this->assertSame([], $net);
    }

    // ─── Unchanged rows ──────────────────────────────────────────

    public function test_unchanged_existing_rows_contribute_nothing(): void
    {
        $net = $this->calculator->compute(
            existing: [
                30 => $this->movement(id: 30, productId: 10, qty: 5),
                31 => $this->movement(id: 31, productId: 11, qty: 3),
            ],
            toUpdate: [],
            toInsert: [],
            toDeleteIds: [],
            movementType: MovementType::PURCHASE,
        );

        $this->assertSame([], $net);
    }

    // ─── Cancellation cases ──────────────────────────────────────

    public function test_insert_and_delete_of_same_quantity_cancel_out(): void
    {
        $net = $this->calculator->compute(
            existing: [
                30 => $this->movement(id: 30, productId: 10, qty: 5),
            ],
            toUpdate: [],
            toInsert: [
                $this->row(productId: 10, qty: 5),
            ],
            toDeleteIds: [30],
            movementType: MovementType::PURCHASE,
        );

        // -5 (delete) + 5 (insert) = 0 → filtered
        $this->assertSame([], $net);
    }

    public function test_partial_cancellation_leaves_net_delta(): void
    {
        $net = $this->calculator->compute(
            existing: [
                30 => $this->movement(id: 30, productId: 10, qty: 5),
            ],
            toUpdate: [],
            toInsert: [
                $this->row(productId: 10, qty: 8),
            ],
            toDeleteIds: [30],
            movementType: MovementType::PURCHASE,
        );

        // -5 (delete) + 8 (insert) = +3
        $this->assertSame(['10::7' => 3], $net);
    }

    // ─── Movement type semantics ─────────────────────────────────

    public function test_decrease_type_produces_negative_delta_on_insert(): void
    {
        $net = $this->calculator->compute(
            existing: [],
            toUpdate: [],
            toInsert: [
                $this->row(productId: 10, qty: 5),
            ],
            toDeleteIds: [],
            movementType: MovementType::SALE,
        );

        $this->assertSame(['10::7' => -5], $net);
    }

    public function test_decrease_type_reversed_correctly(): void
    {
        $net = $this->calculator->compute(
            existing: [
                30 => $this->movement(id: 30, productId: 10, qty: 5),
            ],
            toUpdate: [],
            toInsert: [],
            toDeleteIds: [30],
            movementType: MovementType::SALE,
        );

        // Old contribution was -5. Reverse = +5.
        $this->assertSame(['10::7' => 5], $net);
    }

    // ─── Mixed scenarios ─────────────────────────────────────────

    public function test_mixed_insert_update_delete(): void
    {
        $net = $this->calculator->compute(
            existing: [
                30 => $this->movement(id: 30, productId: 10, qty: 5),
                31 => $this->movement(id: 31, productId: 11, qty: 3),
                32 => $this->movement(id: 32, productId: 12, qty: 2),
            ],
            toUpdate: [
                $this->row(id: 30, productId: 10, qty: 8),   // +3 net
            ],
            toInsert: [
                $this->row(productId: 13, qty: 4),           // +4
            ],
            toDeleteIds: [31],                               // -3
            movementType: MovementType::PURCHASE,
        );

        $this->assertSame([
            '10::7' => 3,
            '11::7' => -3,
            '13::7' => 4,
        ], $net);
    }

    // ─── tupleKey helper ─────────────────────────────────────────

    public function test_tuple_key_with_variant(): void
    {
        $this->assertSame('10:20:7', $this->calculator->tupleKey(10, 20, 7));
    }

    public function test_tuple_key_without_variant(): void
    {
        $this->assertSame('10::7', $this->calculator->tupleKey(10, null, 7));
    }

    public function test_transfer_legs_in_different_warehouses_do_not_cancel(): void
    {
        $net = $this->calculator->compute(
            existing: [],
            toUpdate: [],
            toInsert: [
                $this->row(productId: 42, qty: -10, warehouseId: 1),
                $this->row(productId: 42, qty:  10, warehouseId: 2),
            ],
            toDeleteIds: [],
            movementType: MovementType::TRANSFER,
        );

        $this->assertSame([
            '42::1' => -10,
            '42::2' => 10,
        ], $net);
    }

    // ─── Helpers ─────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    private function row(
        int $productId,
        int $qty,
        ?int $id = null,
        ?int $variantId = null,
        int $warehouseId = 7,
    ): array {
        return [
            'id' => $id,
            'product_id' => $productId,
            'variant_id' => $variantId,
            'quantity' => $qty,
            'warehouse_id' => $warehouseId,
        ];
    }

    private function movement(
        int $id,
        int $productId,
        int $qty,
        ?int $variantId = null,
        int $warehouseId = 7,
    ): StockMovement {
        $m = $this->createMock(StockMovement::class);
        $m->method('getId')->willReturn($id);
        $m->method('getProductId')->willReturn($productId);
        $m->method('getVariantId')->willReturn($variantId);
        $m->method('getQuantity')->willReturn($qty);
        $m->method('getWarehouseId')->willReturn($warehouseId);
        return $m;
    }
}