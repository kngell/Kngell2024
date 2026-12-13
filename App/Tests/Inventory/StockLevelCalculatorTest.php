<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StockLevelCalculatorTest extends TestCase
{
    #[DataProvider('signedDeltaCases')]
    public function test_signed_delta(MovementType $type, int $qty, int $expected): void
    {
        self::assertSame($expected, StockLevelCalculator::signedDelta($type, $qty));
    }

    public function test_apply_delta_returns_triple(): void
    {
        self::assertSame(
            ['previous' => 5, 'new' => 7, 'delta' => 2],
            StockLevelCalculator::applyDelta(5, 2),
        );
    }

    public function test_apply_delta_throws_on_negative_result(): void
    {
        $this->expectException(RuntimeException::class);
        StockLevelCalculator::applyDelta(5, -10);
    }

    public function test_tuple_key_includes_warehouse(): void
    {
        self::assertSame('42:7:3', StockLevelCalculator::tupleKey(42, 7, 3));
        self::assertSame('42::3', StockLevelCalculator::tupleKey(42, null, 3));
    }

    public function test_available_quantity_clamped_at_zero(): void
    {
        self::assertSame(0, StockLevelCalculator::availableQuantity(5, 10));
        self::assertSame(3, StockLevelCalculator::availableQuantity(10, 7));
    }

    public static function signedDeltaCases(): array
    {
        return [
            // always-increase (abs)
            'purchase +10' => [MovementType::PURCHASE,  10, 10],
            'purchase -10' => [MovementType::PURCHASE, -10, 10],
            'return +10' => [MovementType::RETURN,    10, 10],
            'return -10' => [MovementType::RETURN,   -10, 10],

            // always-decrease (-abs)
            'sale +10' => [MovementType::SALE,      10, -10],
            'sale -10' => [MovementType::SALE,     -10, -10],
            'write_off +10' => [MovementType::WRITE_OFF, 10, -10],
            'write_off -10' => [MovementType::WRITE_OFF, -10, -10],

            // sign-dependent (preserve)
            'adjustment +10' => [MovementType::ADJUSTMENT, 10, 10],
            'adjustment -10' => [MovementType::ADJUSTMENT, -10, -10],
            'transfer +10' => [MovementType::TRANSFER,   10, 10],
            'transfer -10' => [MovementType::TRANSFER,  -10, -10],
        ];
    }
}