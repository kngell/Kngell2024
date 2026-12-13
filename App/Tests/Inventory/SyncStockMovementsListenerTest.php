<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SyncStockMovementsListenerTest extends TestCase
{
    // ─── Gating ──────────────────────────────────────────────────

    public function test_throws_when_entity_id_is_missing(): void
    {
        $listener = new SyncStockMovementsListener(
            syncService: $this->createMock(StockMovementSyncServiceInterface::class),
            idNormalizer: $this->idNormalizerStub(),
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('requires a valid stock_event_id');

        $listener->handle($this->event(entityId: 0));
    }

    public function test_returns_null_when_operation_is_delete(): void
    {
        $syncService = $this->createMock(StockMovementSyncServiceInterface::class);
        $syncService
            ->method('sync')
            ->willReturn(new StockMovementsSyncedResult(
                stockEventId: 42,
                insertedCount: 0,
                updatedCount: 0,
                deletedCount: 0,
                changed: false,
            ));

        $listener = new SyncStockMovementsListener($syncService, $this->idNormalizerStub());

        $result = $listener->handle($this->event(
            entityId: 42,
            operation: FeedbackOperation::DELETE,
            formData: $this->validFormData(),
        ));

        $this->assertNull($result);
    }

    public function test_returns_null_when_operation_is_unknown(): void
    {
        $syncService = $this->createMock(StockMovementSyncServiceInterface::class);
        $syncService->expects($this->never())->method('sync');

        $listener = new SyncStockMovementsListener($syncService, $this->idNormalizerStub());

        $result = $listener->handle($this->event(
            entityId: 42,
            operation: FeedbackOperation::ARCHIVE,
            formData: $this->validFormData(),
        ));

        $this->assertNull($result);
    }

    public function test_throws_when_warehouse_id_cannot_be_resolved(): void
    {
        $listener = new SyncStockMovementsListener(
            syncService: $this->createMock(StockMovementSyncServiceInterface::class),
            idNormalizer: $this->idNormalizerStub(['hash:warehouse' => null]),
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('warehouse_id could not be resolved');

        $listener->handle($this->event(
            entityId: 42,
            operation: FeedbackOperation::UPDATE,
            formData: [
                'stock_event_type' => StockEventType::RECEIPT->value,
                'warehouse_id' => 'hash:unknown',
                'stock_reference_type' => 'purchase_order',
            ],
        ));
    }

    // ─── Delegation ──────────────────────────────────────────────

    public function test_delegates_to_sync_service_with_a_complete_context(): void
    {
        $stubResult = new StockMovementsSyncedResult(
            stockEventId: 42,
            insertedCount: 1,
            updatedCount: 0,
            deletedCount: 0,
            changed: true,
        );

        $syncService = $this->createMock(StockMovementSyncServiceInterface::class);
        $syncService
            ->expects($this->once())
            ->method('sync')
            ->with($this->callback(function (StockMovementSyncContext $ctx): bool {
                $this->assertSame(42, $ctx->eventId);
                $this->assertSame('update', $ctx->operation);
                $this->assertSame(7, $ctx->warehouseId);
                $this->assertSame(158, $ctx->performedBy);
                $this->assertSame(MovementType::PURCHASE, $ctx->movementType);
                $this->assertSame('purchase_order', $ctx->formData['stock_reference_type']);
                $this->assertCount(1, $ctx->rawMovements());
                return true;
            }))
            ->willReturn($stubResult);

        $idNormalizer = $this->idNormalizerStub([
            'hash:warehouse' => 7,
            '158' => 158,
        ]);

        $listener = new SyncStockMovementsListener($syncService, $idNormalizer);

        $result = $listener->handle($this->event(
            entityId: 42,
            operation: FeedbackOperation::UPDATE,
            formData: [
                'stock_event_type' => StockEventType::RECEIPT->value,
                'warehouse_id' => 'hash:warehouse',
                'performed_by' => '158',
                'stock_reference_type' => 'purchase_order',
                'movements' => [
                    ['product_id' => 'hash:p', 'quantity' => '5', 'item_condition' => 'new'],
                ],
            ],
        ));

        $this->assertSame($stubResult, $result);
    }

    public function test_operation_is_normalized_to_lowercase(): void
    {
        $syncService = $this->createMock(StockMovementSyncServiceInterface::class);
        $syncService
            ->expects($this->once())
            ->method('sync')
            ->with($this->callback(function (StockMovementSyncContext $ctx): bool {
                return $ctx->operation === 'update';
            }))->willReturn(new StockMovementsSyncedResult(
                stockEventId: 42,
                insertedCount: 0,
                updatedCount: 0,
                deletedCount: 0,
                changed: false,
            ));

        $listener = new SyncStockMovementsListener(
            $syncService,
            $this->idNormalizerStub(['hash:warehouse' => 7]),
        );

        $listener->handle($this->event(
            entityId: 42,
            operation: FeedbackOperation::UPDATE,
            formData: [
                'stock_event_type' => StockEventType::RECEIPT->value,
                'warehouse_id' => 'hash:warehouse',
                'stock_reference_type' => 'purchase_order',
            ],
        ));
    }

    public function test_performed_by_is_null_when_absent(): void
    {
        $syncService = $this->createMock(StockMovementSyncServiceInterface::class);
        $syncService
            ->expects($this->once())
            ->method('sync')
            ->with($this->callback(function (StockMovementSyncContext $ctx): bool {
                return $ctx->performedBy === null;
            }))->willReturn(new StockMovementsSyncedResult(
                stockEventId: 42,
                insertedCount: 0,
                updatedCount: 0,
                deletedCount: 0,
                changed: false,
            ));

        $listener = new SyncStockMovementsListener(
            $syncService,
            $this->idNormalizerStub(['hash:warehouse' => 7]),
        );

        $listener->handle($this->event(
            entityId: 42,
            operation: FeedbackOperation::UPDATE,
            formData: [
                'stock_event_type' => StockEventType::RECEIPT->value,
                'warehouse_id' => 'hash:warehouse',
                'stock_reference_type' => 'purchase_order',
            ],
        ));
    }

    public function test_performed_by_is_null_when_empty_string(): void
    {
        $syncService = $this->createMock(StockMovementSyncServiceInterface::class);
        $syncService
            ->expects($this->once())
            ->method('sync')
            ->with($this->callback(function (StockMovementSyncContext $ctx): bool {
                return $ctx->performedBy === null;
            }))->willReturn(new StockMovementsSyncedResult(
                stockEventId: 42,
                insertedCount: 0,
                updatedCount: 0,
                deletedCount: 0,
                changed: false,
            ));

        $listener = new SyncStockMovementsListener(
            $syncService,
            $this->idNormalizerStub(['hash:warehouse' => 7]),
        );

        $listener->handle($this->event(
            entityId: 42,
            operation: FeedbackOperation::UPDATE,
            formData: [
                'stock_event_type' => StockEventType::RECEIPT->value,
                'warehouse_id' => 'hash:warehouse',
                'performed_by' => '',
                'stock_reference_type' => 'purchase_order',
            ],
        ));
    }

    public function test_reference_type_fallback_to_legacy_key(): void
    {
        $syncService = $this->createMock(StockMovementSyncServiceInterface::class);
        $syncService
            ->expects($this->once())
            ->method('sync')
            ->with($this->callback(function (StockMovementSyncContext $ctx): bool {
                return $ctx->movementType === MovementType::PURCHASE;
            }))->willReturn(new StockMovementsSyncedResult(
                stockEventId: 42,
                insertedCount: 0,
                updatedCount: 0,
                deletedCount: 0,
                changed: false,
            ));

        $listener = new SyncStockMovementsListener(
            $syncService,
            $this->idNormalizerStub(['hash:warehouse' => 7]),
        );

        $listener->handle($this->event(
            entityId: 42,
            operation: FeedbackOperation::INSERT,
            formData: [
                'stock_event_type' => StockEventType::RECEIPT->value,
                'warehouse_id' => 'hash:warehouse',
                'reference_type' => 'purchase_order',
            ],
        ));
    }

    #[DataProvider('nonReceiptEventTypes')]
    public function test_delegates_for_non_receipt_event_types(
        string $eventType,
        MovementType $expectedMovementType,
    ): void {
        $syncService = $this->createMock(StockMovementSyncServiceInterface::class);
        $syncService
            ->expects($this->once())
            ->method('sync')
            ->with($this->callback(function (StockMovementSyncContext $ctx) use ($expectedMovementType): bool {
                return $ctx->movementType === $expectedMovementType;
            }))
            ->willReturn(new StockMovementsSyncedResult(
                stockEventId: 42,
                insertedCount: 0,
                updatedCount: 0,
                deletedCount: 0,
                changed: false,
            ));

        $listener = new SyncStockMovementsListener(
            $syncService,
            $this->idNormalizerStub(['hash:warehouse' => 7]),
        );

        $listener->handle($this->event(
            entityId: 42,
            operation: FeedbackOperation::INSERT,
            formData: [
                'stock_event_type' => $eventType,
                'warehouse_id' => 'hash:warehouse',
                'movements' => [],
            ],
        ));
    }

    public function test_transfer_throws_until_ux_is_shipped(): void
    {
        $syncService = $this->createMock(StockMovementSyncServiceInterface::class);
        $syncService->expects($this->never())->method('sync');   // ← never called: listener throws first

        $listener = new SyncStockMovementsListener($syncService, $this->idNormalizerStub([
            'hash:warehouse' => 7,
        ]));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageMatches('/transfer/i');

        $listener->handle($this->event(
            entityId: 42,
            operation: FeedbackOperation::INSERT,
            formData: [
                'stock_event_type' => 'transfer',
                'warehouse_id' => 'hash:warehouse',   // ← needed: listener resolves warehouse before transfer guard
                'movements' => [],
            ],
        ));
    }
    // ─── Helpers ─────────────────────────────────────────────────

    /**
     * @param array<string, mixed> $formData
     */
    private function event(
        int $entityId,
        FeedbackOperation $operation = FeedbackOperation::UPDATE,
        array $formData = [],
    ): StockEventEvent {
        $dto = EventDataDTO::from(
            eventName: 'stockevent.saved',
            entityId: $entityId,
            operation: $operation,
            formData: $formData,
        );

        return new StockEventEvent($dto);
    }

    /**
     * @return array<string, mixed>
     */
    private function validFormData(): array
    {
        return [
            'stock_event_type' => StockEventType::RECEIPT->value,
            'warehouse_id' => 'hash:warehouse',
            'stock_reference_type' => 'purchase_order',
            'movements' => [],
        ];
    }

    /**
     * @param array<string, int|null> $map
     */
    private function idNormalizerStub(array $map = []): IdValueNormalizer
    {
        $obfuscator = new class ($map) extends ObfuscatorManager {
            public function __construct(private array $map)
            {
            }

            public function deobfuscate(mixed $value): ?int
            {
                if (!is_string($value)) {
                    return null;
                }
                return $this->map[$value] ?? (is_numeric($value) ? (int) $value : null);
            }
        };

        return new IdValueNormalizer($obfuscator);
    }

    public static function nonReceiptEventTypes(): array
    {
        return [
            'return' => ['return',      MovementType::RETURN],
            'sale' => ['sale',        MovementType::SALE],
            'write_off' => ['write_off',   MovementType::WRITE_OFF],
            'adjustment' => ['adjustment',  MovementType::ADJUSTMENT],
            'cycle_count' => ['cycle_count', MovementType::ADJUSTMENT],
        ];
    }
}