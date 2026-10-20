<?php

declare(strict_types=1);

enum ReservationStatus: string
{
    public function getLabel(): string
    {
        return match ($this) {
            self::PENDING => 'Pending',
            self::CONFIRMED => 'Confirmed',
            self::RELEASED => 'Released',
            self::EXPIRED => 'Expired',
        };
    }

    public function isTerminal(): bool
    {
        return match ($this) {
            self::CONFIRMED, self::RELEASED, self::EXPIRED => true,
            self::PENDING => false,
        };
    }
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case RELEASED = 'released';
    case EXPIRED = 'expired';
}