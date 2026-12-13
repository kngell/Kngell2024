<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ModelQueryPayloadTest extends TestCase
{
    private EntityFactoryInterface $entityFactory;
    private Entity $entityPrototype;
    private StockItemModel $testModel;
    private ModelUtilityInterface $utils;

    protected function setUp(): void
    {
        $container = App::getInstance();

        $this->entityFactory = $container->get(EntityFactoryInterface::class);

        $this->entityPrototype = $this->entityFactory->create(
            entityClass: TestEntity::class,
        );

        // --- Model layer stubs -------------------------------------------------
        $this->utils = new ModelUtility();
        /** @var StockItemModel $model */
        $model = $container->get(StockItemModel::class);

        // Can't assign to a readonly prop from here — see note below.
        $this->testModel = $model;
    }

    public function test_wrapped_shape_is_unwrapped_and_modifiers_extracted(): void
    {
        $qp = ModelQueryPayload::create($this->entityPrototype, [
            'conditions' => ['status' => 'active'],
            'page' => 2,
            'perPage' => 20,
            'order_by' => 'created_at DESC',
        ]);

        self::assertSame(['status' => 'active'], $qp->getConditions());
        self::assertSame(2, $qp->getPage());
        self::assertSame(20, $qp->getPerPage());
        self::assertSame(20, $qp->getCalculatedOffset());
        self::assertSame(['created_at' => 'DESC'], $qp->getOrderBy());
        // no leakage
    }

    public function test_flat_shape_still_works(): void
    {
        $qp = ModelQueryPayload::create($this->entityPrototype, [
            'status' => 'active',
            'limit' => 10,
        ]);

        self::assertSame(['status' => 'active'], $qp->getConditions());
        self::assertSame(10, $qp->getLimit());
    }
}