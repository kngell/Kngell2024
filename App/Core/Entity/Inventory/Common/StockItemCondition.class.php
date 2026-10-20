<?php

declare(strict_types=1);

enum StockItemCondition: string
{
    use EnumOptionsTrait;

    public function getLabel(): string
    {
        return match ($this) {
            self::NEW => 'New',
            self::REFURBISHED => 'Refurbished',
            self::USED => 'Used',
            self::DAMAGED => 'Damaged',
        };
    }

    #[Override]
    public static function getAllValues(): array
    {
        return self::values();
    }
    case NEW = 'new';
    case REFURBISHED = 'refurbished';
    case USED = 'used';
    case DAMAGED = 'damaged';
}