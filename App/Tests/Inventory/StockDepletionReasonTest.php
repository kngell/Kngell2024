<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class StockDepletionReasonTest extends TestCase
{
    public function test_every_case_has_a_label(): void
    {
        foreach (StockDepletionReason::cases() as $case) {
            self::assertNotSame('', $case->getLabel(), "No label for {$case->value}");
        }
    }

    public function test_values_fit_varchar_100(): void
    {
        foreach (StockDepletionReason::cases() as $case) {
            self::assertLessThanOrEqual(100, strlen($case->value));
        }
    }
}