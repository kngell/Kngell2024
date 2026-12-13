<?php

declare(strict_types=1);

enum DeleteOption: string
{
    public function isSoft(): bool
    {
        return $this === self::SOFT;
    }

    public function isHard(): bool
    {
        return $this === self::HARD;
    }

    public static function fromString(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        return match (strtolower(trim($value))) {
            'archive', 'soft', 'soft_delete', 'softdelete' => self::SOFT,
            'permanent', 'hard', 'force', 'hard_delete' => self::HARD,
            default => null,
        };
    }
    case SOFT = 'archive';
    case HARD = 'permanent';
}