<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class StockMovementRowNormalizerTest extends TestCase
{
    public function test_normalizes_a_complete_row(): void
    {
        $normalizer = $this->makeNormalizer([
            'hash:id' => 30,
            'hash:prod' => 10,
            'hash:var' => 20,
        ]);

        $result = $normalizer->normalize([[
            'id' => 'hash:id',
            'product_id' => 'hash:prod',
            'variant_id' => 'hash:var',
            'quantity' => '5',
            'item_condition' => 'new',
        ]]);

        $this->assertCount(1, $result);
        $this->assertSame([
            'id' => 30,
            'product_id' => 10,
            'variant_id' => 20,
            'quantity' => 5,
            'item_condition' => StockItemCondition::NEW->value,   // ← was 'new'
        ], $result[0]);
    }

    public function test_row_without_id_is_a_new_movement(): void
    {
        $normalizer = $this->makeNormalizer(['hash:prod' => 10]);

        $result = $normalizer->normalize([[
            'product_id' => 'hash:prod',
            'quantity' => '3',
            'item_condition' => 'used',
        ]]);

        $this->assertNull($result[0]['id']);
        $this->assertSame(10, $result[0]['product_id']);
        $this->assertSame(StockItemCondition::USED->value, $result[0]['item_condition']);   // ← was 'used'
    }

    public function test_defaults_item_condition_to_new(): void
    {
        $normalizer = $this->makeNormalizer(['hash:prod' => 10]);

        $result = $normalizer->normalize([[
            'product_id' => 'hash:prod',
            'quantity' => '3',
        ]]);

        $this->assertSame(StockItemCondition::NEW->value, $result[0]['item_condition']);
    }

    public function test_drops_rows_without_product(): void
    {
        $normalizer = $this->makeNormalizer();

        $result = $normalizer->normalize([
            ['product_id' => '',         'quantity' => '5'],
            ['product_id' => null,       'quantity' => '5'],
            ['product_id' => 'hash:no',  'quantity' => '5'],   // obfuscator returns null
        ]);

        $this->assertSame([], $result);
    }

    public function test_drops_rows_with_non_positive_quantity(): void
    {
        $normalizer = $this->makeNormalizer(['hash:prod' => 10]);

        $result = $normalizer->normalize([
            ['product_id' => 'hash:prod', 'quantity' => '0'],
            ['product_id' => 'hash:prod', 'quantity' => '-5'],
            ['product_id' => 'hash:prod', 'quantity' => ''],
            ['product_id' => 'hash:prod', 'quantity' => 'abc'],
        ]);

        $this->assertSame([], $result);
    }

    public function test_empty_draft_row_is_silently_dropped(): void
    {
        $normalizer = $this->makeNormalizer();

        $result = $normalizer->normalize([[
            'id' => '',
            'product_id' => '',
            'variant_id' => '',
            'quantity' => '',
            'item_condition' => '',
        ]]);

        $this->assertSame([], $result);
    }

    public function test_skips_non_array_rows(): void
    {
        $normalizer = $this->makeNormalizer(['hash:prod' => 10]);

        $result = $normalizer->normalize([
            'not an array',
            null,
            42,
            ['product_id' => 'hash:prod', 'quantity' => '5'],
        ]);

        $this->assertCount(1, $result);
        $this->assertSame(10, $result[0]['product_id']);
    }

    public function test_preserves_index_agnostic_order(): void
    {
        $normalizer = $this->makeNormalizer([
            'hash:p1' => 10,
            'hash:p2' => 20,
        ]);

        $result = $normalizer->normalize([
            5 => ['product_id' => 'hash:p1', 'quantity' => '1'],
            7 => ['product_id' => 'hash:p2', 'quantity' => '2'],
        ]);

        $this->assertCount(2, $result);
        $this->assertSame(10, $result[0]['product_id']);
        $this->assertSame(20, $result[1]['product_id']);
    }

    public function test_accepts_plain_numeric_inputs(): void
    {
        $normalizer = $this->makeNormalizer();

        $result = $normalizer->normalize([[
            'id' => '30',
            'product_id' => '10',
            'variant_id' => '20',
            'quantity' => '5',
        ]]);

        $this->assertSame(30, $result[0]['id']);
        $this->assertSame(10, $result[0]['product_id']);
        $this->assertSame(20, $result[0]['variant_id']);
    }

    public function test_variant_id_is_null_when_absent(): void
    {
        $normalizer = $this->makeNormalizer(['hash:prod' => 10]);

        $result = $normalizer->normalize([[
            'product_id' => 'hash:prod',
            'quantity' => '1',
        ]]);

        $this->assertNull($result[0]['variant_id']);
    }

    /**
     * @param array<string, int> $obfuscatorMapping
     */
    private function makeNormalizer(array $obfuscatorMapping = []): StockMovementRowNormalizer
    {
        $obfuscator = new class ($obfuscatorMapping) extends ObfuscatorManager {
            public function __construct(private array $mapping)
            {
            }

            public function deobfuscate(mixed $value): ?int
            {
                if (!is_string($value)) {
                    return null;
                }
                return $this->mapping[$value] ?? null;
            }
        };

        return new StockMovementRowNormalizer(new IdValueNormalizer($obfuscator));
    }
}