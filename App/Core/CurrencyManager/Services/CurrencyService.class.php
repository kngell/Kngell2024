<?php

declare(strict_types=1);

final class CurrencyService implements CurrencyLookupInterface
{
    private array $currencies = [];

    public function __construct(
        private CurrencyModel $currencyModel,
        private string $defaultCurrency,
        private readonly RegionContextInterface $regionContext,
    ) {
    }

    public function getActiveCurrencies(): array
    {
        try {
            $currencies = $this->getCurrencies();

            $options = ['' => '-- Select Currency --'];
            foreach ($currencies as $currency) {
                if ($currency instanceof Currency) {
                    $options[$currency->getId()] = $this->formatCurrencyLabel($currency);
                }
            }
            return $options;
        } catch (QueryResultException $e) {
            error_log('CurrencyService: Failed to load currencies - ' . $e->getMessage());
            return $this->getDefaultCurrencies();
        }
    }

    public function findCurrencyById(int $currencyId): ?Entity
    {
        try {
            return $this->currencyModel->find($currencyId)->asClass();
        } catch (QueryResultException $e) {
            error_log("CurrencyService: Failed to get currency ID {$currencyId} - " . $e->getMessage());
            return null;
        }
    }

    public function getDefaultCurrency(): ?Currency
    {
        $code = $this->regionContext->getCurrencyCode();
        $currencies = $this->getCurrencies();
        $defaultCurrency = null;
        /** @var Currency $currency */
        foreach ($currencies as $currency) {
            if ($currency->getCurrencyCode() === $code) {
                return $currency;
            }
            if ($currency->getIsDefault()) {
                $defaultCurrency = $currency;
            }
        }
        if ($defaultCurrency !== null) {
            return $defaultCurrency;
        }
        return null;
    }

    public function getCurrencyById(int $currencyId): ?Currency
    {
        try {
            return $this->currencyModel->find($currencyId)->asClass();
        } catch (QueryResultException $e) {
            error_log("CurrencyService: Failed to get currency ID {$currencyId} - " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get currency code by ID (useful for display).
     */
    public function getCurrencyCodeById(int $currencyId): string
    {
        $currency = $this->getCurrencyById($currencyId);
        return $currency ? $currency->getCurrencyCode() : $this->defaultCurrency;
    }

    private function getCurrencies(): array
    {
        if (!empty($this->currencies)) {
            return $this->currencies;
        }
        $this->currencies = $this->currencyModel->findActive();
        return $this->currencies;
    }

    private function formatCurrencyLabel(Currency $currency): string
    {
        $symbol = $currency->getSymbol();
        $name = $currency->getCurrencyName();
        $code = $currency->getCurrencyCode();

        if (!empty($symbol)) {
            return "{$symbol} {$name} ({$code})";
        }

        return "{$name} ({$code})";
    }

    private function getDefaultCurrencies(): array
    {
        // Fallback hardcoded currencies with IDs
        return [
            '' => '-- Select Currency --',
            '1' => '€ Euro (EUR)',
            '2' => '$ US Dollar (USD)',
            '3' => '£ British Pound (GBP)',
        ];
    }
}