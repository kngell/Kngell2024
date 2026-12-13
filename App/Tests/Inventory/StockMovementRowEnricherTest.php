<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class StockMovementRowEnricherTest extends TestCase
{
    private StockMovementRowEnricher $enricher;

    protected function setUp(): void
    {
        $this->enricher = new StockMovementRowEnricher(new StockLevelDeltaCalculator());
    }

    // ─── Empty ───────────────────────────────────────────────────

    public function test_empty_rows_returns_empty(): void
    {
        $result = $this->enricher->enrich(
            rows: [],
            movementType: MovementType::PURCHASE,
            levels: [],
            netChanges: [],
            eventId: 42,
            warehouseId: 7,
            performedBy: null,
        );

        $this->assertSame([], $result);
    }

    // ─── Basic enrichment ────────────────────────────────────────

    public function test_enriches_a_single_insert(): void
    {
        $result = $this->enricher->enrich(
            rows: [
                ['product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => 'new'],
            ],
            movementType: MovementType::PURCHASE,
            levels: [
                '10::7' => $this->level(quantity: 100),          // ← was '10:'
            ],
            netChanges: ['10::7' => 5],                           // ← was '10:'
            eventId: 42,
            warehouseId: 7,
            performedBy: 158,
        );

        $this->assertCount(1, $result);
        $this->assertSame(42, $result[0]['stock_event_id']);
        $this->assertSame(10, $result[0]['product_id']);
        $this->assertSame(5, $result[0]['quantity']);
        $this->assertSame(100, $result[0]['previous_quantity']);
        $this->assertSame(105, $result[0]['new_quantity']);
        $this->assertSame('new', $result[0]['item_condition']);
        $this->assertSame(7, $result[0]['warehouse_id']);
        $this->assertSame(158, $result[0]['performed_by']);
        $this->assertArrayNotHasKey('id', $result[0]);
        $this->assertNull($result[0]['variant_id']);              // ← was assertArrayNotHasKey
    }

    public function test_preserves_id_on_update(): void
    {
        $result = $this->enricher->enrich(
            rows: [
                ['id' => 30, 'product_id' => 10, 'variant_id' => null, 'quantity' => 8, 'item_condition' => 'new'],
            ],
            movementType: MovementType::PURCHASE,
            levels: ['10::7' => $this->level(quantity: 100)],     // ← was '10:'
            netChanges: ['10::7' => 3],                           // ← was '10:'
            eventId: 42,
            warehouseId: 7,
            performedBy: null,
        );

        $this->assertSame(30, $result[0]['id']);
    }

    public function test_includes_variant_id_when_set(): void
    {
        $result = $this->enricher->enrich(
            rows: [
                ['product_id' => 10, 'variant_id' => 20, 'quantity' => 5, 'item_condition' => 'new'],
            ],
            movementType: MovementType::PURCHASE,
            levels: ['10:20:7' => $this->level(quantity: 50)],    // ← was '10:20'
            netChanges: ['10:20:7' => 5],                         // ← was '10:20'
            eventId: 42,
            warehouseId: 7,
            performedBy: null,
        );

        $this->assertSame(20, $result[0]['variant_id']);
    }

    public function test_performed_by_is_null_when_absent(): void
    {
        $result = $this->enricher->enrich(
            rows: [
                ['product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => 'new'],
            ],
            movementType: MovementType::PURCHASE,
            levels: ['10::7' => $this->level(quantity: 100)],
            netChanges: ['10::7' => 5],
            eventId: 42,
            warehouseId: 7,
            performedBy: null,
        );

        $this->assertArrayHasKey('performed_by', $result[0]);
        $this->assertNull($result[0]['performed_by']);     // ← was assertArrayNotHasKey
    }

    // ─── Quantities computed against net change ──────────────────

    public function test_previous_and_new_reflect_net_change_not_row_delta(): void
    {
        // Level starts at 100. Net change is +10 (two inserts of 5).
        // Both rows should show {previous:100, new:110}.
        $result = $this->enricher->enrich(
            rows: [
                ['product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => 'new'],
                ['product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => 'new'],
            ],
            movementType: MovementType::PURCHASE,
            levels: ['10::7' => $this->level(quantity: 100)],     // ← was '10:'
            netChanges: ['10::7' => 10],                          // ← was '10:'
            eventId: 42,
            warehouseId: 7,
            performedBy: null,
        );

        $this->assertCount(2, $result);
        $this->assertSame(100, $result[0]['previous_quantity']);
        $this->assertSame(110, $result[0]['new_quantity']);
        $this->assertSame(100, $result[1]['previous_quantity']);
        $this->assertSame(110, $result[1]['new_quantity']);
    }

    public function test_decrease_type_reflected_in_new_quantity(): void
    {
        $result = $this->enricher->enrich(
            rows: [
                ['product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => 'new'],
            ],
            movementType: MovementType::SALE,
            levels: ['10::7' => $this->level(quantity: 100)],     // ← was '10:'
            netChanges: ['10::7' => -5],                          // ← was '10:'
            eventId: 42,
            warehouseId: 7,
            performedBy: null,
        );

        $this->assertSame(100, $result[0]['previous_quantity']);
        $this->assertSame(95, $result[0]['new_quantity']);
    }

    // ─── Error cases ─────────────────────────────────────────────

    public function test_throws_when_tuple_has_no_locked_level(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No locked stock level for tuple "10::7"');   // ← was "10:"

        $this->enricher->enrich(
            rows: [
                ['product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => 'new'],
            ],
            movementType: MovementType::PURCHASE,
            levels: [],
            netChanges: ['10::7' => 5],                           // ← was '10:'
            eventId: 42,
            warehouseId: 7,
            performedBy: null,
        );
    }

    public function test_throws_when_new_quantity_would_be_negative(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Stock level would go negative for tuple "10::7"');   // ← was "10:"

        $this->enricher->enrich(
            rows: [
                ['product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => 'new'],
            ],
            movementType: MovementType::SALE,
            levels: ['10::7' => $this->level(quantity: 3)],       // ← was '10:'
            netChanges: ['10::7' => -5],                          // ← was '10:'
            eventId: 42,
            warehouseId: 7,
            performedBy: null,
        );
    }

    // ─── Multiple tuples ─────────────────────────────────────────

    public function test_multiple_tuples_enriched_independently(): void
    {
        $result = $this->enricher->enrich(
            rows: [
                ['product_id' => 10, 'variant_id' => null, 'quantity' => 5, 'item_condition' => 'new'],
                ['product_id' => 11, 'variant_id' => 20, 'quantity' => 3, 'item_condition' => 'used'],
            ],
            movementType: MovementType::PURCHASE,
            levels: [
                '10::7' => $this->level(quantity: 100),           // ← was '10:'
                '11:20:7' => $this->level(quantity: 50),          // ← was '11:20'
            ],
            netChanges: [
                '10::7' => 5,                                     // ← was '10:'
                '11:20:7' => 3,                                   // ← was '11:20'
            ],
            eventId: 42,
            warehouseId: 7,
            performedBy: null,
        );

        $this->assertSame(100, $result[0]['previous_quantity']);
        $this->assertSame(105, $result[0]['new_quantity']);
        $this->assertSame(50, $result[1]['previous_quantity']);
        $this->assertSame(53, $result[1]['new_quantity']);
    }

    // ─── Helpers ─────────────────────────────────────────────────

    private function level(int $quantity): StockLevel
    {
        $level = $this->createMock(StockLevel::class);
        $level->method('getQuantity')->willReturn($quantity);
        return $level;
    }
}