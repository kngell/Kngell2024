<?php

declare(strict_types=1);

enum MovementType: string
{
    use EnumOptionsTrait;

    public function displayName(): string
    {
        return $this->getLabel();
    }

    /**
     * True only when the movement type is inherently an increase,
     * regardless of line sign.
     */
    public function isAlwaysIncrease(): bool
    {
        return match ($this) {
            self::PURCHASE, self::RETURN => true,
            default => false,
        };
    }

    /**
     * True only when the movement type is inherently a decrease,
     * regardless of line sign.
     */
    public function isAlwaysDecrease(): bool
    {
        return match ($this) {
            self::SALE, self::WRITE_OFF => true,
            default => false,
        };
    }

    /**
     * True when the direction depends on the line's quantity sign
     * (transfer, adjustment).
     */
    public function isSignDependent(): bool
    {
        return match ($this) {
            self::TRANSFER, self::ADJUSTMENT => true,
            default => false,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::PURCHASE => 'Purchase (Stock In)',
            self::SALE => 'Sale (Stock Out)',
            self::RETURN => 'Customer Return',
            self::ADJUSTMENT => 'Stock Adjustment',
            self::TRANSFER => 'Warehouse Transfer',
            self::WRITE_OFF => 'Write Off',
        };
    }

    /** @return string[] */
    public static function getAllValues(): array
    {
        return self::values();
    }

    case PURCHASE = 'purchase';
    case SALE = 'sale';
    case RETURN = 'return';
    case ADJUSTMENT = 'adjustment';
    case TRANSFER = 'transfer';
    case WRITE_OFF = 'write_off';
}