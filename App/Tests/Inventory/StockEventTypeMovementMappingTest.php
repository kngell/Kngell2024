<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StockEventTypeMovementMappingTest extends TestCase
{
    #[DataProvider('eventToMovement')]
    public function test_to_movement_type(
        StockEventType $eventType,
        MovementType $expected,
    ): void {
        self::assertSame($expected, $eventType->toMovementType());
    }

    public function test_every_event_type_has_a_mapping(): void
    {
        foreach (StockEventType::cases() as $case) {
            self::assertInstanceOf(
                MovementType::class,
                $case->toMovementType(),
                "No mapping for {$case->value}",
            );
        }
    }

    public function test_purchase_and_return_are_always_increase(): void
    {
        self::assertTrue(MovementType::PURCHASE->isAlwaysIncrease());
        self::assertTrue(MovementType::RETURN->isAlwaysIncrease());
    }

    public function test_sale_and_write_off_are_always_decrease(): void
    {
        self::assertTrue(MovementType::SALE->isAlwaysDecrease());
        self::assertTrue(MovementType::WRITE_OFF->isAlwaysDecrease());
    }

    public function test_transfer_and_adjustment_are_sign_dependent(): void
    {
        self::assertTrue(MovementType::TRANSFER->isSignDependent());
        self::assertTrue(MovementType::ADJUSTMENT->isSignDependent());
    }

    public static function eventToMovement(): array
    {
        return [
            'receipt → purchase' => [StockEventType::RECEIPT,    MovementType::PURCHASE],
            'return → return' => [StockEventType::RETURN,     MovementType::RETURN],
            'sale → sale' => [StockEventType::SALE,       MovementType::SALE],
            'write_off → write_off' => [StockEventType::WRITE_OFF,  MovementType::WRITE_OFF],
            'transfer → transfer' => [StockEventType::TRANSFER,   MovementType::TRANSFER],
            'cycle_count → adjust' => [StockEventType::CYCLE_COUNT, MovementType::ADJUSTMENT],
            'adjustment → adjust' => [StockEventType::ADJUSTMENT, MovementType::ADJUSTMENT],
        ];
    }
}