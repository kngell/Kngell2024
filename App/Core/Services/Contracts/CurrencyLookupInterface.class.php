<?php

declare(strict_types=1);
// Define a minimal contract for currency lookups

interface CurrencyLookupInterface
{
    /**
     * Finds a Currency entity by its primary ID.
     *
     * @param int $currencyId
     *
     * @return Entity|null A Currency entity object.
     */
    public function findCurrencyById(int $currencyId): ?Entity;

    public function getActiveCurrencies(): array;

    public function getDefaultCurrency(): ?Currency;
}