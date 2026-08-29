<?php

declare(strict_types=1);

enum CardBrand: string
{
    /**
     * Check if this card brand is currently active/supported.
     */
    public function exists(): bool
    {
        return match($this) {
            self::VISA,
            self::MASTERCARD,
            self::AMEX,
            self::DISCOVER => true,
            self::JCB,
            self::DINERS => false, // Not currently supported
            default => false,
        };
    }

    public function getCVVLength(): int
    {
        return $this === self::AMEX ? 4 : 3;
    }

    public function getIconClass(): string
    {
        return match($this) {
            self::VISA => 'icon-visa',
            self::MASTERCARD => 'icon-mastercard',
            self::AMEX => 'icon-amex',
            self::DISCOVER => 'icon-discover',
            self::JCB => 'icon-jcb',
            self::DINERS => 'icon-diners',
        };
    }

    public function getDisplayName(): string
    {
        return match($this) {
            self::VISA => 'Visa',
            self::MASTERCARD => 'Mastercard',
            self::AMEX => 'American Express',
            self::DISCOVER => 'Discover',
            self::JCB => 'JCB',
            self::DINERS => 'Diners Club',
        };
    }

    /**
     * Check if a string value is a valid enum case.
     */
    public static function has(string $brand): bool
    {
        return self::tryFrom($brand) !== null;
    }

    /**
     * Check if a string is both valid AND active.
     */
    public static function isAvailable(string $brand): bool
    {
        $cardBrand = self::tryFrom($brand);
        return $cardBrand !== null && $cardBrand->exists();
    }

    public static function fromNumber(string $cardNumber): ?self
    {
        $cleaned = preg_replace('/\D/', '', $cardNumber);

        $patterns = [
            'visa' => '/^4/',
            'mastercard' => '/^(5[1-5]|2[2-7])/',
            'amex' => '/^3[47]/',
            'discover' => '/^(6011|65|64[4-9])/',
            'jcb' => '/^35/',
            'diners' => '/^(30[0-5]|36|38)/',
        ];

        foreach ($patterns as $brand => $pattern) {
            if (preg_match($pattern, $cleaned)) {
                return self::tryFrom($brand);
            }
        }

        return null;
    }
    case VISA = 'visa';
    case MASTERCARD = 'mastercard';
    case AMEX = 'amex';
    case DISCOVER = 'discover';
    case JCB = 'jcb';
    case DINERS = 'diners';
}