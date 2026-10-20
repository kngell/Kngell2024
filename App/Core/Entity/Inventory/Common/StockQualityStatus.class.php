<?php

declare(strict_types=1);

enum StockQualityStatus: string
{
    use EnumOptionsTrait;

    public function getLabel(): string
    {
        return match ($this) {
            self::PASSED => 'Passed — all items acceptable',
            self::PARTIAL => 'Partial — some items damaged',
            self::FAILED => 'Failed — significant issues found',
            self::PENDING => 'Pending — further inspection needed',
        };
    }

    #[Override]
    public static function getAllValues(): array
    {
        return self::values();
    }
    case PASSED = 'passed';
    case PARTIAL = 'partial';
    case FAILED = 'failed';
    case PENDING = 'pending';
}