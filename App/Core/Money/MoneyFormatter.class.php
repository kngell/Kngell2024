<?php

declare(strict_types=1);

use Brick\Money\Money;

final class MoneyFormatter
{
    private const int DEFAULT_DECIMALS = 2;
    private const string DEFAULT_DECIMAL_SEPARATOR = ',';
    private const string DEFAULT_THOUSANDS_SEPARATOR = ' ';
    private const string DEFAULT_CURRENCY_POSITION = 'after';

    private array $numberFormat = [];

    public function __construct(
        private readonly FormatterInterface $formatter,
        private readonly RegionContextInterface $regionContext,
    ) {
        $this->loadNumberFormat();
    }

    public function format(Money $money, ?array $format = null): string
    {
        $amount = (float) (string) $money->getAmount();
        $currencyCode = $money->getCurrency()->getCurrencyCode();
        $format = $format ?? $this->getNumberFormat();

        return $this->formatter->formatCurrency($amount, $currencyCode, $format);
    }

    public function formatWithDecimals(Money $money, int $decimals): string
    {
        $format = $this->getNumberFormat();
        $amount = (float) (string) $money->getAmount();
        $currencyCode = $money->getCurrency()->getCurrencyCode();

        // Override fraction digits
        $format['fraction_digits'] = $decimals;

        return $this->formatter->formatCurrency($amount, $currencyCode, $format);
    }

    /**
     * Format Money without currency symbol.
     */
    public function formatNumberOnly(Money $money, ?int $decimals = null): string
    {
        $amount = (float) (string) $money->getAmount();
        $format = $this->getNumberFormat();
        $decimals = $decimals ?? $format['fraction_digits'] ?? self::DEFAULT_DECIMALS;

        return $this->formatter->formatNumber($amount, $format, $decimals);
    }

    public function formatForJson(Money $money): array
    {
        return [
            'raw' => (float) (string) $money->getAmount(),
            'formatted' => $this->format($money),
            'currency' => $money->getCurrency()->getCurrencyCode(),
            'symbol' => $this->formatter->getCurrencySymbol($money->getCurrency()->getCurrencyCode()),
        ];
    }

    public function getSymbol(string $currencyCode): string
    {
        return $this->formatter->getCurrencySymbol($currencyCode);
    }

    public function isZero(Money $money): bool
    {
        return (float) (string) $money->getAmount() === 0.0;
    }

    public function isPositive(Money $money): bool
    {
        return (float) (string) $money->getAmount() > 0.0;
    }

    public function isNegative(Money $money): bool
    {
        return (float) (string) $money->getAmount() < 0.0;
    }

    private function loadNumberFormat(): void
    {
        $this->numberFormat = [
            'fraction_digits' => self::DEFAULT_DECIMALS,
            'decimal_separator' => self::DEFAULT_DECIMAL_SEPARATOR,
            'thousands_separator' => self::DEFAULT_THOUSANDS_SEPARATOR,
            'currency_position' => self::DEFAULT_CURRENCY_POSITION,
        ];

        // Try to get format from region context
        try {
            $regionFormat = $this->regionContext->getNumberFormat();
            if ($regionFormat) {
                $this->numberFormat = array_merge($this->numberFormat, $regionFormat);
            }
        } catch (Exception $e) {
            // Fallback to defaults
        }
    }

    private function getNumberFormat(): array
    {
        return $this->numberFormat;
    }
}