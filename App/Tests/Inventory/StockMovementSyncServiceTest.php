<?php

declare(strict_types=1);

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class StockMovementSyncServiceTest extends TestCase
{
    private StockMovementModel $movementModel;
    private StockLevelModel $stockLevelModel;

    protected function setUp(): void
    {
        $this->movementModel = $this->createMock(StockMovementModel::class);
        $this->stockLevelModel = $this->createMock(StockLevelModel::class);
    }

    // ─── Empty / no-op ───────────────────────────────────────────

    public function test_empty_payload_returns_no_change(): void
    {
        $this->movementModel->expects($this->never())->method('save');
        $this->movementModel->expects($this->never())->method('delete');
        $this->stockLevelModel->expects($this->never())->method('save');
        $this->stockLevelModel->expects($this->never())->method('lockFor');

        $result = $this->service()->sync($this->context(movements: []));

        $this->assertFalse($result->changed);
        $this->assertSame(0, $result->insertedCount);
        $this->assertSame(0, $result->updatedCount);
        $this->assertSame(0, $result->deletedCount);
    }

    public function test_empty_draft_row_is_dropped_and_no_change_is_returned(): void
    {
        $result = $this->service()->sync($this->context(movements: [
            ['id' => '', 'product_id' => '', 'variant_id' => '', 'quantity' => '', 'item_condition' => ''],
        ]));

        $this->assertFalse($result->changed);
    }

    public function test_sync_with_sale_movement_type_negates_positive_payload(): void
    {
        // A SALE event with a positive payload quantity must produce a
        // negative level delta (signedDelta forces -abs for SALE).
        $this->movementModel->method('save')->willReturn($this->successResult());

        $level = $this->level(quantity: 100);
        $level->expects($this->once())->method('setQuantity')->with(95);   // 100 - 5

        $this->stockLevelModel->method('lockFor')->willReturn($level);
        $this->stockLevelModel->method('save')->willReturn($this->successResult());

        $this->service()->sync($this->context(
            movements: [
                ['product_id' => 'hash:p', 'variant_id' => '', 'quantity' => '5', 'item_condition' => 'new'],
            ],
            movementType: MovementType::SALE,
        ));
    }

    public function test_sync_throws_for_transfer_until_ux_is_shipped(): void
    {
        // (If the guard lives in the listener, this test moves there instead.)
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/transfer/i');

        $this->service()->sync($this->context(
            movements: [
                ['product_id' => 'hash:p', 'variant_id' => '', 'quantity' => '5', 'item_condition' => 'new'],
            ],
            movementType: MovementType::TRANSFER,
        ));
    }

    // ─── Insert ──────────────────────────────────────────────────

    public function test_insert_creates_new_movement_and_updates_level(): void
    {
        $this->movementModel
            ->method('save')
            ->willReturn($this->successResult());

        $this->stockLevelModel
            ->expects($this->once())
            ->method('lockFor')
            ->with(10, null, 7)
            ->willReturn($this->level(quantity: 100));

        $this->stockLevelModel
            ->expects($this->once())
            ->method('save')
            ->willReturn($this->successResult());

        $result = $this->service()->sync($this->context(movements: [
            ['product_id' => 'hash:p', 'variant_id' => '', 'quantity' => '5', 'item_condition' => 'new'],
        ]));

        $this->assertTrue($result->changed);
        $this->assertSame(1, $result->insertedCount);
        $this->assertSame(0, $result->updatedCount);
        $this->assertSame(0, $result->deletedCount);
    }

    // ─── Update ──────────────────────────────────────────────────

    public function test_update_changes_movement_and_adjusts_level(): void
    {
        $existing = $this->movement(id: 30, productId: 10, qty: 5, condition: StockItemCondition::NEW->value);

        $this->movementModel
            ->method('all')
            ->willReturn($this->collectionResult([$existing]));

        $this->movementModel
            ->method('save')
            ->willReturn($this->successResult());

        $this->stockLevelModel
            ->method('lockFor')
            ->willReturn($this->level(quantity: 100));

        $this->stockLevelModel
            ->method('save')
            ->willReturn($this->successResult());

        $result = $this->service()->sync($this->context(
            operation: 'update',
            movements: [
                ['id' => 'hash:30', 'product_id' => 'hash:p', 'variant_id' => '', 'quantity' => '8', 'item_condition' => 'new'],
            ],
        ));

        $this->assertTrue($result->changed);
        $this->assertSame(0, $result->insertedCount);
        $this->assertSame(1, $result->updatedCount);
    }

    public function test_unchanged_update_returns_no_change(): void
    {
        $existing = $this->movement(id: 30, productId: 10, qty: 5, condition: StockItemCondition::NEW->value);

        $this->movementModel
            ->method('all')
            ->willReturn($this->collectionResult([$existing]));

        $this->movementModel->expects($this->never())->method('save');
        $this->stockLevelModel->expects($this->never())->method('lockFor');
        $this->stockLevelModel->expects($this->never())->method('save');

        $result = $this->service()->sync($this->context(
            operation: 'update',
            movements: [
                ['id' => 'hash:30', 'product_id' => 'hash:p', 'variant_id' => '', 'quantity' => '5', 'item_condition' => 'new'],
            ],
        ));

        $this->assertFalse($result->changed);
    }

    // ─── Delete ──────────────────────────────────────────────────

    public function test_delete_removes_orphans_and_decrements_level(): void
    {
        $existing = $this->movement(id: 30, productId: 10, qty: 5, condition: StockItemCondition::NEW->value);

        $this->movementModel
            ->method('all')
            ->willReturn($this->collectionResult([$existing]));

        $this->movementModel
            ->expects($this->once())
            ->method('delete')
            ->with(['id' => [30]])
            ->willReturn($this->successResult());

        $level = $this->level(quantity: 100);
        $this->stockLevelModel->method('lockFor')->willReturn($level);

        $this->stockLevelModel
            ->expects($this->once())
            ->method('save')
            ->willReturn($this->successResult());

        $result = $this->service()->sync($this->context(
            operation: 'update',
            movements: [],
        ));

        $this->assertTrue($result->changed);
        $this->assertSame(0, $result->insertedCount);
        $this->assertSame(0, $result->updatedCount);
        $this->assertSame(1, $result->deletedCount);
    }

    public function test_delete_only_tuple_updates_level(): void
    {
        // Regression guard: a delete with no other rows on the tuple must
        // still adjust the level. This was broken in the original listener.
        $existing = $this->movement(id: 30, productId: 10, qty: 5, condition: StockItemCondition::NEW->value);

        $this->movementModel
            ->method('all')
            ->willReturn($this->collectionResult([$existing]));

        $this->movementModel
            ->method('delete')
            ->willReturn($this->successResult());

        // Mock returns 100 from getQuantity() regardless of any setQuantity()
        // call — the assertion below observes the *interaction* (setQuantity(95))
        // rather than the mock's internal state.
        /** @var StockLevel&MockObject $level */
        $level = $this->level(quantity: 100);

        $level
            ->expects($this->once())
            ->method('setQuantity')
            ->with(95);

        $level
            ->expects($this->once())
            ->method('recomputeAvailableQuantity');

        $level
            ->expects($this->once())
            ->method('recomputeStockLevelStatus');

        $this->stockLevelModel
            ->method('lockFor')
            ->willReturn($level);

        $this->stockLevelModel
            ->expects($this->once())
            ->method('save')
            ->with([$level])
            ->willReturn($this->successResult());

        $this->service()->sync($this->context(
            operation: 'update',
            movements: [],
        ));
    }

    // ─── Mixed ───────────────────────────────────────────────────

    public function test_mixed_insert_update_delete(): void
    {
        $m30 = $this->movement(id: 30, productId: 10, qty: 5, condition: StockItemCondition::NEW->value);
        $m31 = $this->movement(id: 31, productId: 11, qty: 3, condition: StockItemCondition::USED->value);

        $this->movementModel
            ->method('all')
            ->willReturn($this->collectionResult([$m30, $m31]));

        $this->movementModel
            ->method('save')
            ->willReturn($this->successResult());

        $this->movementModel
            ->method('delete')
            ->willReturn($this->successResult());

        $this->stockLevelModel
            ->method('lockFor')
            ->willReturnCallback(function (int $productId): StockLevel {
                return $this->level(quantity: $productId === 10 ? 100 : 50);
            });

        $this->stockLevelModel
            ->method('save')
            ->willReturn($this->successResult());

        $result = $this->service()->sync($this->context(
            operation: 'update',
            movements: [
                // insert new
                ['id' => '', 'product_id' => 'hash:p', 'variant_id' => '', 'quantity' => '4', 'item_condition' => StockItemCondition::NEW->value],
                // update m30
                ['id' => 'hash:30', 'product_id' => 'hash:p', 'variant_id' => '', 'quantity' => '8', 'item_condition' => StockItemCondition::NEW->value],
                // m31 not present → delete
            ],
        ));

        $this->assertTrue($result->changed);
        $this->assertSame(1, $result->insertedCount);
        $this->assertSame(1, $result->updatedCount);
        $this->assertSame(1, $result->deletedCount);
    }

    // ─── Error propagation ───────────────────────────────────────

    public function test_throws_when_movement_save_fails(): void
    {
        $this->movementModel
            ->method('save')
            ->willReturn($this->failureResult());

        $this->stockLevelModel
            ->method('lockFor')
            ->willReturn($this->level(quantity: 100));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed to synchronize stock movements');

        $this->service()->sync($this->context(movements: [
            ['product_id' => 'hash:p', 'variant_id' => '', 'quantity' => '5', 'item_condition' => StockItemCondition::NEW->value],
        ]));
    }

    public function test_throws_when_delete_fails(): void
    {
        $existing = $this->movement(id: 30, productId: 10, qty: 5, condition: StockItemCondition::NEW->value);

        $this->movementModel
            ->method('all')
            ->willReturn($this->collectionResult([$existing]));

        $this->movementModel
            ->method('delete')
            ->willReturn($this->failureResult());

        $this->stockLevelModel->method('lockFor')->willReturn($this->level(quantity: 100));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed to delete orphan stock movements');

        $this->service()->sync($this->context(operation: 'update', movements: []));
    }

    // ─── movementIds contract ────────────────────────────────────

    public function test_movement_ids_are_intentionally_left_empty(): void
    {
        // movementIds is not populated today. When a caller needs it, wire up
        // the id-only query in StockMovementSyncService::sync() and update
        // this test to assert the expected ids.
        $this->movementModel
            ->method('save')
            ->willReturn($this->successResult());

        $this->stockLevelModel->method('lockFor')->willReturn($this->level(quantity: 100));
        $this->stockLevelModel->method('save')->willReturn($this->successResult());

        $result = $this->service()->sync($this->context(movements: [
            ['product_id' => 'hash:p', 'variant_id' => '', 'quantity' => '5', 'item_condition' => StockItemCondition::NEW->value],
        ]));

        $this->assertTrue($result->changed);
        $this->assertSame([], $result->movementIds);
        $this->assertSame(0, $result->count());
    }

    public function test_movement_ids_query_is_not_issued_on_save(): void
    {
        // Regression guard: the service must not perform an extra id-only
        // query. Only loadExisting (for updates) reads movements.
        $m30 = $this->movement(id: 30, productId: 10, qty: 5, condition: StockItemCondition::NEW->value);

        $this->movementModel
            ->expects($this->once())   // only loadExisting
            ->method('all')
            ->willReturn($this->collectionResult([$m30]));

        $this->movementModel
            ->method('save')
            ->willReturn($this->successResult());

        $this->stockLevelModel->method('lockFor')->willReturn($this->level(quantity: 100));
        $this->stockLevelModel->method('save')->willReturn($this->successResult());

        $this->service()->sync($this->context(
            operation: 'update',
            movements: [
                ['id' => 'hash:30', 'product_id' => 'hash:p', 'variant_id' => '', 'quantity' => '8', 'item_condition' => StockItemCondition::NEW->value],
            ],
        ));

        // No further assertion — the ->once() expectation is the check.
    }

    // ─── Factory helpers ─────────────────────────────────────────

    private function service(): StockMovementSyncService
    {
        $obfuscator = new class () extends ObfuscatorManager {
            public function __construct()
            {
            }

            public function deobfuscate(mixed $value): ?int
            {
                if (!is_string($value) || $value === '') {
                    return null;
                }
                if (str_starts_with($value, 'hash:p')) {
                    return 10;
                }
                if (str_starts_with($value, 'hash:')) {
                    return (int) substr($value, 5);
                }
                return null;
            }
        };

        $idNormalizer = new IdValueNormalizer($obfuscator);

        return new StockMovementSyncService(
            movementModel: $this->movementModel,
            stockLevelModel: $this->stockLevelModel,
            normalizer: new StockMovementRowNormalizer($idNormalizer),
            classifier: new StockMovementClassifier(),
            deltaCalculator: new StockLevelDeltaCalculator(),
            enricher: new StockMovementRowEnricher(new StockLevelDeltaCalculator()),
        );
    }

    /**
     * @param array<int|string, mixed> $movements
     */
    private function context(
        array $movements,
        string $operation = 'insert',
        int $eventId = 42,
        int $warehouseId = 7,
        ?int $performedBy = null,
        MovementType $movementType = MovementType::PURCHASE,
    ): StockMovementSyncContext {
        return new StockMovementSyncContext(
            eventId: $eventId,
            operation: $operation,
            formData: ['movements' => $movements],
            warehouseId: $warehouseId,
            performedBy: $performedBy,
            movementType: $movementType,
        );
    }

    private function movement(
        int $id,
        int $productId,
        int $qty,
        string $condition,
        ?int $variantId = null,
        int $warehouseId = 7,
    ): StockMovement {
        $m = $this->createMock(StockMovement::class);
        $m->method('getId')->willReturn($id);
        $m->method('getProductId')->willReturn($productId);
        $m->method('getVariantId')->willReturn($variantId);
        $m->method('getQuantity')->willReturn($qty);
        $m->method('getItemCondition')->willReturn(StockItemCondition::from($condition));
        $m->method('getWarehouseId')->willReturn($warehouseId);   // ← added
        return $m;
    }

    private function level(int $quantity): StockLevel
    {
        $level = $this->createMock(StockLevel::class);
        $level->method('getQuantity')->willReturn($quantity);
        return $level;
    }

    private function successResult(): QueryResult
    {
        $r = $this->createMock(QueryResult::class);
        $r->method('isSuccess')->willReturn(true);
        return $r;
    }

    private function failureResult(): QueryResult
    {
        $r = $this->createMock(QueryResult::class);
        $r->method('isSuccess')->willReturn(false);
        return $r;
    }

    /**
     * @param StockMovement[] $items
     */
    private function collectionResult(array $items): QueryResult
    {
        $r = $this->createMock(QueryResult::class);
        $r->method('asClass')->willReturn($items);
        return $r;
    }
}