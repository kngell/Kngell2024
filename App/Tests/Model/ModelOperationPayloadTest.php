<?php

declare(strict_types=1);
use PHPUnit\Framework\TestCase;

final class ModelOperationPayloadTest extends TestCase
{
    private EntityFactoryInterface $entityFactory;
    private Entity $entityPrototype;
    private ModelUtility $utility;

    protected function setUp(): void
    {
        $container = App::getInstance();
        $this->entityFactory = $container->get(EntityFactoryInterface::class);

        $this->entityPrototype = $this->entityFactory->create(entityClass: TestEntity::class);
        $this->utility = new ModelUtility();   // ← real, not stub
    }

    public function test_is_conditional_update_true_when_no_id_and_conditions(): void
    {
        $payload = ModelOperationPayload::create(
            data: ['quantity' => 0],
            prototype: $this->entityPrototype,
            returning: [],
            params: ['conditions' => ['status_id' => 2]],
        );

        self::assertFalse($payload->hasId());
        self::assertTrue($payload->hasConditions());
        self::assertTrue($payload->isConditionalUpdate());
    }

    public function test_is_conditional_update_false_when_id_present(): void
    {
        $payload = ModelOperationPayload::create(
            data: ['id' => 10, 'quantity' => 0],
            prototype: $this->entityPrototype,
            returning: [],
            params: ['conditions' => ['status_id' => 2]],
        );

        self::assertTrue($payload->hasId());
        self::assertTrue($payload->hasConditions());
        self::assertFalse($payload->isConditionalUpdate());
    }

    public function test_is_conditional_update_false_when_no_conditions(): void
    {
        $payload = ModelOperationPayload::create(
            data: ['quantity' => 0],
            prototype: $this->entityPrototype,
            returning: [],
            params: [],
        );

        self::assertFalse($payload->hasId());
        self::assertFalse($payload->hasConditions());
        self::assertFalse($payload->isConditionalUpdate());
    }

    public function test_prepare_save_detects_conditions_in_params(): void
    {
        // (same as before, unchanged)
        [$payload] = $this->utility->prepareSave(
            ['quantity' => 0],
            $this->entityPrototype,
            ['conditions' => ['status_id' => 2]],
        );
        self::assertTrue($payload->isConditionalUpdate());

        [$payload] = $this->utility->prepareSave(
            ['quantity' => 0],
            $this->entityPrototype,
            ['status_id' => 2],
        );
        self::assertTrue($payload->isConditionalUpdate());

        [$payload] = $this->utility->prepareSave(
            ['quantity' => 0],
            $this->entityPrototype,
            ['limit' => 10],
        );
        self::assertFalse($payload->isConditionalUpdate());

        [$payload] = $this->utility->prepareSave(
            ['quantity' => 0],
            $this->entityPrototype,
            [],
        );
        self::assertFalse($payload->isConditionalUpdate());
    }

    public function test_conditions_are_extracted_from_params(): void
    {
        $payload = ModelOperationPayload::create(
            data: ['quantity' => 0],
            prototype: $this->entityPrototype,
            params: ['conditions' => ['status_id' => 2], 'limit' => 10],
        );

        self::assertSame(['status_id' => 2], $payload->getConditions());
        self::assertTrue($payload->hasConditions());
        self::assertTrue($payload->hasExplicitConditions());
    }

    public function test_implicit_conditions_are_extracted(): void
    {
        $payload = ModelOperationPayload::create(
            data: ['quantity' => 0],
            prototype: $this->entityPrototype,
            params: ['status_id' => 2, 'warehouse_id' => 6],
        );

        self::assertSame(['status_id' => 2, 'warehouse_id' => 6], $payload->getConditions());
        self::assertTrue($payload->hasConditions());
        self::assertFalse($payload->hasExplicitConditions());
    }

    public function test_delete_option_is_extracted(): void
    {
        $payload = ModelOperationPayload::create(
            data: ['quantity' => 0],
            prototype: $this->entityPrototype,
            params: ['deleteOption' => 'archive'],
        );

        self::assertSame('archive', $payload->getDeleteOption());
    }

    public function test_archived_at_is_extracted_and_normalized(): void
    {
        $payload = ModelOperationPayload::create(
            data: ['quantity' => 0],
            prototype: $this->entityPrototype,
            params: ['archived_at' => '2024-01-01 00:00:00'],
        );

        self::assertInstanceOf(DateTimeImmutable::class, $payload->getArchivedAt());
    }

    public function test_pk_merged_with_explicit_conditions(): void
    {
        $payload = ModelOperationPayload::create(
            data: ['id' => 10, 'quantity' => 45],
            prototype: $this->entityPrototype,
            params: ['conditions' => ['status_id' => 2]],
        );

        self::assertSame(['id' => 10, 'status_id' => 2], $payload->getConditionsWithPk());
    }

    public function test_bulk_collection_pk_condition_includes_ids(): void
    {
        $payload = ModelOperationPayload::create(
            data: [
                ['id' => 10, 'quantity' => 5],
                ['product_id' => 36, 'quantity' => 9],
            ],
            prototype: $this->entityPrototype,
            params: [],
        );

        // Only the item with an id goes into updatesById.
        self::assertSame([10], $payload->getIds());
        self::assertTrue($payload->hasIds());
        self::assertNull($payload->getUpdateId());   // ← single updateId is null for collections

        // Fix 11: pk condition must include the ids array, not null.
        // Fix 8: assoc shape (not list) for empty-conditions collections.
        self::assertSame(
            ['id' => [10]],
            $payload->getConditionsWithPk(),
        );
    }

    public function test_single_pk_condition_uses_scalar_updateId(): void
    {
        $payload = ModelOperationPayload::create(
            data: ['id' => 10, 'quantity' => 5],
            prototype: $this->entityPrototype,
            params: [],
        );

        self::assertSame(10, $payload->getUpdateId());
        self::assertSame(['id' => 10], $payload->getConditionsWithPk());
    }
    // In ModelOperationPayloadTest or a new DeleteOptionTest:

    public function test_delete_option_normalizes_legacy_spellings(): void
    {
        self::assertSame(DeleteOption::SOFT, DeleteOption::fromString('archive'));
        self::assertSame(DeleteOption::SOFT, DeleteOption::fromString('soft_delete'));
        self::assertSame(DeleteOption::SOFT, DeleteOption::fromString('soft'));
        self::assertSame(DeleteOption::SOFT, DeleteOption::fromString('ARCHIVE'));  // case-insensitive
        self::assertSame(DeleteOption::HARD, DeleteOption::fromString('permanent'));
        self::assertSame(DeleteOption::HARD, DeleteOption::fromString('hard'));
        self::assertSame(DeleteOption::HARD, DeleteOption::fromString('force'));
        self::assertNull(DeleteOption::fromString(null));
        self::assertNull(DeleteOption::fromString('garbage'));
        self::assertNull(DeleteOption::fromString(''));
    }

    public function test_is_soft_delete_predicate(): void
    {
        $soft = ModelOperationPayload::create(
            data: ['id' => 10],
            prototype: $this->entityPrototype,
            params: ['deleteOption' => 'archive'],
        );
        self::assertTrue($soft->isSoftDelete());

        $softLegacy = ModelOperationPayload::create(
            data: ['id' => 10],
            prototype: $this->entityPrototype,
            params: ['deleteOption' => 'soft_delete'],
        );
        self::assertTrue($softLegacy->isSoftDelete());

        $hard = ModelOperationPayload::create(
            data: ['id' => 10],
            prototype: $this->entityPrototype,
            params: ['deleteOption' => 'permanent'],
        );
        self::assertFalse($hard->isSoftDelete());

        $none = ModelOperationPayload::create(
            data: ['id' => 10],
            prototype: $this->entityPrototype,
            params: [],
        );
        self::assertNull($none->isSoftDelete());
    }
}