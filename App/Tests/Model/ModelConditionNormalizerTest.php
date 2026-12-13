<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ModelConditionNormalizerTest extends TestCase
{
    private Entity $entityPrototype;
    private ModelConditionNormalizer $normalizer;
    private EntityFactoryInterface $entityFactory;

    protected function setUp(): void
    {
        $container = App::getInstance();
        $this->entityFactory = $container->get(EntityFactoryInterface::class);

        $this->entityPrototype = $this->entityFactory->create(
            entityClass: TestEntity::class,
        );
        $this->entityPrototype = $this->entityFactory->create(entityClass: TestEntity::class);
        $this->normalizer = new ModelConditionNormalizer($this->entityPrototype);
    }

    public function test_explicit_conditions_are_extracted(): void
    {
        $result = $this->normalizer->normalize([
            'conditions' => ['status_id' => 2],
            'limit' => 10,
        ]);

        self::assertSame(['status_id' => 2], $result['conditions']);
        self::assertSame(['limit' => 10], $result['modifiers']);
        self::assertTrue($result['hasExplicitConditions']);
    }

    public function test_implicit_conditions_are_preserved(): void
    {
        $result = $this->normalizer->normalize([
            'status_id' => 2,
            'limit' => 10,
        ]);

        self::assertSame(['status_id' => 2], $result['conditions']);
        self::assertSame(['limit' => 10], $result['modifiers']);
        self::assertFalse($result['hasExplicitConditions']);
    }

    public function test_numeric_conditions_are_preserved(): void
    {
        $result = $this->normalizer->normalize([
            'variant_id is null',
            'limit' => 10,
        ]);

        self::assertSame(['variant_id is null'], $result['conditions']);
        self::assertSame(['limit' => 10], $result['modifiers']);
        self::assertFalse($result['hasExplicitConditions']);
    }

    public function test_nested_groups_are_preserved(): void
    {
        $result = $this->normalizer->normalize([
            '(', 'product_id', 36, 'OR', 'warehouse_id', 6, ')',
        ]);

        self::assertSame(
            ['(', 'product_id', 36, 'OR', 'warehouse_id', 6, ')'],
            $result['conditions'],
        );
        self::assertSame([], $result['modifiers']);
    }

    public function test_explicit_conditions_key_must_be_array(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->normalizer->normalize(['conditions' => 'foo']);
    }

    public function test_modifiers_are_detected_case_insensitively(): void
    {
        $result = $this->normalizer->normalize([
            'LIMIT' => 10,
            'Page' => 2,
            'status_id' => 2,
        ]);

        self::assertSame(['status_id' => 2], $result['conditions']);
        self::assertArrayHasKey('LIMIT', $result['modifiers']);
        self::assertArrayHasKey('Page', $result['modifiers']);
    }

    public function test_is_modifier_recognizes_all_aliases(): void
    {
        self::assertTrue($this->normalizer->isModifier('limit'));
        self::assertTrue($this->normalizer->isModifier('LIMIT'));
        self::assertTrue($this->normalizer->isModifier('perPage'));
        self::assertTrue($this->normalizer->isModifier('per_page'));
        self::assertTrue($this->normalizer->isModifier('order_by'));
        self::assertTrue($this->normalizer->isModifier('keyField'));
        self::assertFalse($this->normalizer->isModifier('status_id'));
        self::assertFalse($this->normalizer->isModifier('id'));
    }

    public function test_explicit_conditions_accepts_assoc_shape(): void
    {
        $result = $this->normalizer->normalize([
            'conditions' => ['status_id' => 2, 'warehouse_id' => 6],
        ]);

        self::assertSame(['status_id' => 2, 'warehouse_id' => 6], $result['conditions']);
        self::assertTrue($result['hasExplicitConditions']);
    }

    public function test_explicit_conditions_accepts_numeric_list_shape(): void
    {
        $result = $this->normalizer->normalize([
            'conditions' => ['(', 'product_id', 36, 'OR', 'warehouse_id', 6, ')'],
            'limit' => 10,
        ]);

        self::assertSame(
            ['(', 'product_id', 36, 'OR', 'warehouse_id', 6, ')'],
            $result['conditions'],
        );
        self::assertSame(['limit' => 10], $result['modifiers']);
        self::assertTrue($result['hasExplicitConditions']);
    }

    public function test_explicit_conditions_accepts_mixed_shape(): void
    {
        $result = $this->normalizer->normalize([
            'conditions' => ['status_id' => 2, 0 => 'deleted_at is null'],
        ]);

        self::assertSame(
            ['status_id' => 2, 0 => 'deleted_at is null'],
            $result['conditions'],
        );
        self::assertTrue($result['hasExplicitConditions']);
    }

    public function test_explicit_conditions_accepts_key_value_pair_list(): void
    {
        $result = $this->normalizer->normalize([
            'conditions' => ['status_id', 2, 'warehouse_id', 6],
        ]);

        self::assertSame(
            ['status_id', 2, 'warehouse_id', 6],
            $result['conditions'],
        );
        self::assertTrue($result['hasExplicitConditions']);
    }

    public function test_explicit_conditions_throws_on_non_array(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->normalizer->normalize(['conditions' => 'foo']);
    }

    public function test_explicit_conditions_throws_on_null(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->normalizer->normalize(['conditions' => null]);
    }

    public function test_explicit_conditions_merge_with_sequential_pair_siblings(): void
    {
        $result = $this->normalizer->normalize([
            'status', 'red',
            'conditions' => ['c1' => 'v1', 'c2' => 'v2'],
        ]);

        // Explicit + implicit merged, shape preserved.
        self::assertSame(
            ['c1' => 'v1', 'c2' => 'v2', 0 => 'status', 1 => 'red'],
            $result['conditions'],
        );
        self::assertTrue($result['hasExplicitConditions']);
    }

    public function test_entity_field_collision_wins_over_modifier(): void
    {
        $prototype = $this->entityFactory->create(TestEntityWithOrderColumn::class);
        $normalizer = new ModelConditionNormalizer($prototype);

        $result = $normalizer->normalize([
            'order' => 5,
            'status_id' => 2,
        ]);

        // `order` is a column, so it's a condition, not a modifier.
        self::assertSame(['order' => 5, 'status_id' => 2], $result['conditions']);
        self::assertSame([], $result['modifiers']);
    }

    public function test_non_colliding_modifier_still_works(): void
    {
        $prototype = $this->entityFactory->create(TestEntityWithOrderColumn::class);
        $normalizer = new ModelConditionNormalizer($prototype);

        $result = $normalizer->normalize([
            'order_by' => 'created_at DESC',   // `order_by` is not a column
            'status_id' => 2,
        ]);

        self::assertSame(['status_id' => 2], $result['conditions']);
        self::assertArrayHasKey('order_by', $result['modifiers']);
    }

    public function test_uppercase_modifier_alias_not_treated_as_collision(): void
    {
        $prototype = $this->entityFactory->create(TestEntityWithOrderColumn::class);
        $normalizer = new ModelConditionNormalizer($prototype);

        $result = $normalizer->normalize([
            'ORDER' => 'asc',        // uppercase modifier alias
            'status_id' => 2,
        ]);

        // Uppercase ORDER should still be a modifier even when the entity
        // has an `order` column, because the case distinguishes intent.
        self::assertSame(['status_id' => 2], $result['conditions']);
        self::assertArrayHasKey('ORDER', $result['modifiers']);
    }

    public function test_uppercase_modifier_not_treated_as_collision(): void
    {
        $prototype = $this->entityFactory->create(TestEntityWithOrderColumn::class);
        $normalizer = new ModelConditionNormalizer($prototype);

        $result = $normalizer->normalize([
            'ORDER' => 'asc',        // uppercase: modifier, not the `order` column
            'status_id' => 2,
        ]);

        self::assertSame(['status_id' => 2], $result['conditions']);
        self::assertArrayHasKey('ORDER', $result['modifiers']);
    }
}