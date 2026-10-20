<?php

declare(strict_types=1);

enum StockEventStatus: string
{
    use EnumOptionsTrait;

    public function getLabel(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::POSTED => 'Posted',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function getBadgeVariant(): string
    {
        return match ($this) {
            self::DRAFT => 'neutral',
            self::POSTED => 'success',
            self::CANCELLED => 'danger',
        };
    }

    #[Override]
    public static function getAllValues(): array
    {
        return self::values();
    }
    case DRAFT = 'draft';
    case POSTED = 'posted';
    case CANCELLED = 'cancelled';
}