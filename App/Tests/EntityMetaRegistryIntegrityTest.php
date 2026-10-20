<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class EntityMetaRegistryIntegrityTest extends TestCase
{
    public function testEveryEntityKeyLoadsItsYamlWithoutError(): void
    {
        $registry = new EntityMetaRegistry();
        $failed = [];

        foreach (EntityKey::cases() as $case) {
            try {
                if ($case === EntityKey::CONTENT_BLOCK) {
                    // CONTENT_BLOCK is polymorphic — requires BlockType
                    $registry->get($case, BlockType::HERO);
                    $registry->get($case, BlockType::SMALL_BANNER);
                } else {
                    $registry->get($case);
                }
            } catch (Throwable $e) {
                $failed[] = sprintf('%s: %s', $case->name, $e->getMessage());
            }
        }

        self::assertSame([], $failed, sprintf(
            "Entity config load failures:\n%s",
            implode("\n", $failed),
        ));
    }

    public function testCategoryYamlIsCompleteForGenericSaveList(): void
    {
        $meta = (new EntityMetaRegistry())->get(EntityKey::CATEGORY);
        self::assertNotNull($meta->crud, 'Category must have crud block');
        self::assertNotNull($meta->cache, 'Category must have cache block');
        self::assertNotNull($meta->form, 'Category must have form block');
        self::assertNotNull($meta->table, 'Category must have table block');
        self::assertNotNull($meta->adapter, 'Category must have adapter block');
        self::assertNotEmpty($meta->basePath);
    }

    public function testFallbackRule_MissingYamlUsesEmptyButNotCrash(): void
    {
        // Rule: entity registry must not crash even before migration — pure YAML path
        // (legacy fallback removed). All EntityKey cases now have YAML, but guard remains.
        $registry = new EntityMetaRegistry();
        foreach ([EntityKey::HERO, EntityKey::WAREHOUSE, EntityKey::FOOTER_ABOUT] as $case) {
            $meta = $registry->get($case);
            self::assertSame($case, $meta->key);
            // Pure YAML provides at least displayName/plural without crashing
            self::assertNotEmpty($meta->displayName);
            self::assertNotEmpty($meta->plural);
        }
    }
}