<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ModelIntegrationTest extends TestCase
{
    private StockItemModel $testModel;
    private EntityManagerInterface $em;
    private Entity $entityPrototype;
    private ModelUtilityInterface $utils;

    protected function setUp(): void
    {
        $container = App::getInstance();
        $this->testModel = $container->get(StockItemModel::class);
        $this->em = $container->get(EntityManagerInterface::class);
        $this->entityPrototype = $this->testModel->getEntity();
        $this->utils = $container->get(ModelUtilityInterface::class);
    }

    public function test_mixed_save_preserves_update_returning_rows(): void
    {
        $int = rand(10, 20000);
        $sync = $this->testModel->save([
            ['id' => 10, 'quantity' => $int],
            [
                'product_id' => 36,
                'quantity' => 9,
                'warehouse_id' => 6,
                'source_movement_id' => 21,
                'source_event_id' => 34,
                'received_at' => '2026-01-01 00:00:00',
            ],
        ], ['returning' => 'id']);

        $updateRows = $sync->getSubResultForUpdate()->asArray();
        $insertRows = $sync->getSubResultForInsert()->asArray();

        self::assertNotEmpty($updateRows, 'Update sub-result should have RETURNING rows');
        self::assertNotEmpty($insertRows, 'Insert sub-result should have RETURNING rows');
    }

    public function test_as_class_on_skipped_update_does_not_crash(): void
    {
        $current = $this->testModel->one(['conditions' => ['id' => 10]])->asClass();
        self::assertNotNull($current, 'Row id=10 must exist');

        $result = $this->testModel->save(['id' => 10, 'quantity' => $current->getQuantity()]);

        self::assertTrue($result->wasSkipped());
        self::assertSame([], $result->asClass());
        self::assertSame([], $result->asArray());
    }

    public function test_bulk_update_with_conditions_returns_updated_ids(): void
    {
        $sync = $this->testModel->save([
            ['id' => 10, 'quantity' => random_int(100000, 200000)],
            ['id' => 11, 'quantity' => random_int(100000, 200000)],
        ], ['variant_id is null', 'returning' => 'id']);

        $ids = array_column($sync->asArray(), 'id');
        sort($ids);

        self::assertSame([10, 11], $ids);
    }

    public function test_update_with_conditions_no_soft_delete_does_not_type_error(): void
    {
        // $model->update($data, $conditions) with no currentOperation set
        // (regression: buildUpdateDataWithTimestamps received null for ?string param)
        $result = $this->testModel->update(
            ['quantity' => 0],
            ['conditions' => ['warehouse_id' => 6]],
        );

        self::assertTrue($result->isSuccess());
    }

    public function test_conditional_update_without_soft_delete(): void
    {
        // Ensure currentOperation() returns null when no soft-delete is in flight
        $result = $this->testModel->update(
            ['quantity' => 0],
            ['conditions' => ['warehouse_id' => 6]],
        );
        self::assertNotInstanceOf(TypeError::class, $result);
    }

    public function test_insert_collection_with_only_ids_is_skipped(): void
    {
        $payload = ModelOperationPayload::create(
            data: [
                ['id' => 10, 'quantity' => 5],
                ['id' => 20, 'quantity' => 7],
            ],
            prototype: $this->entityPrototype,
            params: [],
        );

        self::assertTrue($payload->isCollection());
        self::assertFalse($payload->hasInserts());   // all items have ids
        self::assertSame([10, 20], $payload->getIds());
    }

    public function test_insert_strategy_skips_when_no_inserts(): void
    {
        $payload = ModelOperationPayload::create(
            data: [['id' => 10, 'quantity' => 5]],
            prototype: $this->entityPrototype,
            params: [],
        );

        // Route manually through the strategy
        $result = (new ModelOperationInsert($this->utils, $this->testModel))
            ->execute($this->em, $this->entityPrototype, $payload);

        self::assertTrue($result->wasSkipped());
        self::assertStringContainsString('No inserts', $result->getSkipReason());
    }

    public function test_conditional_update_writes_only_user_fields(): void
    {
        $id = 10;
        $before = $this->testModel->one(['conditions' => ['id' => $id]])->asArray();
        self::assertNotNull($before['created_at']);

        // When we conditionally update quantity via the model,
        $result = $this->testModel->update(
            ['quantity' => 0],
            ['conditions' => ['warehouse_id' => $before['warehouse_id']]],
        );
        self::assertTrue($result->isSuccess());

        // Then quantity changed and created_at is untouched.
        $after = $this->testModel->one(['conditions' => ['id' => $id]])->asArray();
        self::assertSame(0, (int) $after['quantity']);
        self::assertSame($before['created_at'], $after['created_at']);
    }

    public function test_collection_with_no_ids_and_conditions_is_not_conditional_only(): void
    {
        $payload = ModelOperationPayload::create(
            data: [['quantity' => 5], ['quantity' => 7]],
            prototype: $this->entityPrototype,
            params: ['conditions' => ['warehouse_id' => 6]],
        );

        self::assertTrue($payload->isCollection());
        self::assertFalse($payload->hasId());
        self::assertTrue($payload->hasConditions());
        self::assertFalse($payload->isConditionalOnly());
    }

    public function test_resolve_id_handles_array_and_entity(): void
    {
        $payload = ModelOperationPayload::create(
            data: ['quantity' => 5],
            prototype: $this->entityPrototype,
            params: [],
        );

        self::assertSame(10, $payload->resolveId(['id' => 10, 'quantity' => 5]));

        $entity = clone $this->entityPrototype;
        $entity->assign(['id' => 20, 'quantity' => 5]);
        self::assertSame(20, $payload->resolveId($entity));

        self::assertNull($payload->resolveId(['quantity' => 5]));
        self::assertNull($payload->resolveId('not-an-array'));
    }

    public function test_collection_with_no_ids_throws_clear_error(): void
    {
        $this->expectException(DataAccessLayerException::class);
        $this->expectExceptionMessage('Bulk update requires ids in the collection');

        $this->testModel->update(
            [['quantity' => 5], ['quantity' => 7]],
            ['conditions' => ['warehouse_id' => 6]],
        );
    }

    // public function test_soft_delete_with_legacy_soft_delete_option(): void
    // {
    //     // Was routing to hard delete before the enum fix.
    //     $result = $this->testModel->delete(
    //         [
    //             'id' => 10,
    //             'deleteOption' => 'soft_delete',
    //         ],
    //     );

    //     self::assertTrue($result->isSuccess());

    //     $row = $this->testModel->one(['conditions' => ['id' => 10]])->asArray();
    //     self::assertNotNull($row['deleted_at']);   // soft-deleted, row still there
    // }

    // public function test_soft_delete_on_non_soft_deletable_throws(): void
    // {
    //     $this->expectException(DataAccessLayerException::class);
    //     $this->expectExceptionMessage('not a SoftDeletableInterface');

    //     // Use a model whose entity does NOT implement SoftDeletableInterface.
    //     $this->testModel->delete(['id' => 10, 'deleteOption' => 'archive']);
    // }
}