<?php

declare(strict_types=1);

enum PaymentMethod: string
{
    public function isCardPayment(): bool
    {
        return $this === self::CARD;
    }

    public function isDigitalWallet(): bool
    {
        return in_array($this, [self::APPLE_PAY, self::GOOGLE_PAY], true);
    }

    public function requiresRedirect(): bool
    {
        return $this === self::PAYPAL;
    }

    public function getDisplayName(): string
    {
        return match($this) {
            self::CARD => 'Credit / Debit Card',
            self::PAYPAL => 'PayPal',
            self::APPLE_PAY => 'Apple Pay',
            self::GOOGLE_PAY => 'Google Pay',
        };
    }

    public function exists(): bool
    {
        return match($this) {
            self::CARD, self::PAYPAL, self::APPLE_PAY, self::GOOGLE_PAY => true,
            default => false,
        };
    }

    public static function isAvailable(string $type): bool
    {
        $method = self::tryFrom($type);
        return $method !== null && $method->exists();
    }

    public static function has(string $type): bool
    {
        return self::tryFrom($type) !== null;
    }
    case CARD = 'card';
    case PAYPAL = 'paypal';
    case APPLE_PAY = 'applepay';
    case GOOGLE_PAY = 'googlepay';
}