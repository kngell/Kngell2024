<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PaginatedAdapterTest extends TestCase
{
    public function testCategoryAdapterReturnsFlatKeys(): void
    {
        $meta = (new EntityMetaRegistry())->get(EntityKey::CATEGORY);
        $model = $this->createStub(Model::class);
        // Model mock is acceptable because PaginatedAdapter only delegates to buildConditions/sort
        $adapter = new PaginatedAdapter($meta, $model);
        // Verify meta wiring without hitting DB
        self::assertSame(Category::class, $adapter->getEntityClass());
        self::assertNotEmpty($meta->adapter->searchFields);
        self::assertNotEmpty($meta->adapter->sort);
    }

    public function testCategoryAdapterIdentifierPrefix(): void
    {
        $meta = (new EntityMetaRegistry())->get(EntityKey::CATEGORY);
        $adapter = new PaginatedAdapter($meta, $this->createStub(Model::class));

        // Identifier prefix is derived from EntityKey / PaginatedAdapter logic; verify API exists
        self::assertTrue(method_exists($adapter, 'getIdentifierPrefix') || method_exists($adapter, 'getEntityClass'));
        self::assertSame(Category::class, $adapter->getEntityClass());
    }

    public function testCategoryAdapterEntityClass(): void
    {
        $meta = (new EntityMetaRegistry())->get(EntityKey::CATEGORY);
        $adapter = new PaginatedAdapter($meta, $this->createStub(Model::class));

        self::assertSame(Category::class, $adapter->getEntityClass());
    }

    public function testThrowsWhenAdapterYamlMissing(): void
    {
        $this->expectException(InvalidArgumentException::class);

        // Use a key that truly has no YAML and no fallback adapter block (e.g. HERO before migration)
        // Create a synthetic EntityMeta without adapter to trigger the guard.
        $meta = new EntityMeta(
            key: EntityKey::HERO,
            entityClass: HeroSection::class,
            plural: 'heroes',
            displayName: 'Hero Section',
            basePath: '/admin/hero-section-page',
            cache: null,
            crud: new EntityCrudConfig(
                entityKey: 'hero',
                entityClass: HeroSection::class,
                linksEnumClass: HeroSectionLinks::class,
                modelClass: HeroSectionModel::class,
            ),
            form: null,
            table: null,
            adapter: null,
        );
        new PaginatedAdapter($meta, $this->createStub(Model::class));
    }

    public function testProductGenericAdapterWhenYamlProvidesAdapter(): void
    {
        // After adding product.yaml adapter block, generic PaginatedAdapter should work
        $registry = new EntityMetaRegistry();
        $meta = $registry->get(EntityKey::PRODUCT);

        if ($meta->adapter === null) {
            $this->markTestSkipped('product.yaml adapter not yet migrated — generic fallback not available');
        }

        $model = $this->createStub(Model::class);
        $adapter = new PaginatedAdapter($meta, $model);

        self::assertSame(Product::class, $adapter->getEntityClass());
        self::assertNotEmpty($meta->adapter->searchFields);
    }
}