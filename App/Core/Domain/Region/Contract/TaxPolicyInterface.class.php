<?php

declare(strict_types=1);

interface TaxPolicyInterface
{
    /**
     * Whether displayed prices for the given region conventionally include tax.
     */
    public function priceIncludesTax(string $regionCode): bool;

    /**
     * Default tax rate for the given region (e.g. 0.20 for 20% VAT).
     */
    public function taxRate(string $regionCode): float;
}