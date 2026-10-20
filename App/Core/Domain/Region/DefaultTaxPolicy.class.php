<?php

declare(strict_types=1);

final class DefaultTaxPolicy implements TaxPolicyInterface
{
    /** Regions whose displayed prices include tax. */
    private const PRICE_INCLUDES_TAX = ['EU', 'GB', 'AU', 'NZ'];

    /** Default VAT/GST rate per region. */
    private const RATES = [
        'EU' => 0.20,
        'GB' => 0.20,
        'FR' => 0.20,
        'DE' => 0.19,
        'IT' => 0.22,
        'ES' => 0.21,
        'US' => 0.0,
        'CA' => 0.05,
        'AU' => 0.10,
        'NZ' => 0.15,
        'JP' => 0.10,
        'SG' => 0.07,
    ];

    public function priceIncludesTax(string $regionCode): bool
    {
        return in_array($regionCode, self::PRICE_INCLUDES_TAX, true);
    }

    public function taxRate(string $regionCode): float
    {
        return self::RATES[$regionCode] ?? 0.0;
    }
}