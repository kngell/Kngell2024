<?php

declare(strict_types=1);

use Brick\Math\Exception\MathException;
use Brick\Money\Context;
use Brick\Money\Context\AutoContext;
use Brick\Money\Context\CustomContext;
use Brick\Money\Context\DefaultContext;
use Brick\Money\Currency;
use Brick\Money\Exception\CurrencyMismatchException;
use Brick\Money\Money;

final class MoneyManager
{
    private const string DEFAULT_CONTEXT_TYPE = 'auto';
    private const int DEFAULT_CUSTOM_CONTEXT_SCALE = 2;

    private Currency $currency;
    private array $currencyCache = [];
    private string $contextType;

    public function __construct(
        private readonly RegionContextInterface $regionContext,
        private readonly CurrencyCodeProviderInterface $currencyCodeProvider,
        ?string $currencyCode = null,
        ?string $regionCode = null,
        ?string $contextType = null,
    ) {
        $this->contextType = $contextType ?? self::DEFAULT_CONTEXT_TYPE;

        if ($regionCode !== null) {
            $currencyCode = $this->currencyCodeProvider->getSystemDefaultCurrencyCode($regionCode);
        } elseif ($currencyCode === null) {
            $currencyCode = $this->regionContext->getCurrencyCode();
        }

        if (!$this->currencyCodeProvider->isValidCurrency($currencyCode)) {
            throw new InvalidArgumentException(
                sprintf('Invalid currency code: "%s"', $currencyCode),
            );
        }

        $this->currency = Currency::of($currencyCode);
    }

    // ─── Money Creation ──────────────────────────────────────────

    public function createMoney(
        int|float|string|null $amount,
        ?string $currencyCode = null,
        ?string $contextType = null,
    ): Money {
        if ($amount === null) {
            $amount = '0';
        }

        if (is_float($amount)) {
            $amount = $this->floatToString($amount);
        }

        $currency = $currencyCode
            ? $this->getCurrencyFromCode($currencyCode)
            : $this->currency;

        $context = $this->getContext($contextType);

        return Money::of((string) $amount, $currency, $context);
    }

    public function createMoneyFromFloat(float $amount, ?string $currencyCode = null): Money
    {
        return $this->createMoney((string) $amount, $currencyCode);
    }

    public function createMoneyFromCurrencyId(int|float|string|null $amount, int $currencyId): Money
    {
        $currencyCode = $this->currencyCodeProvider->getCurrencyCode($currencyId);
        return $this->createMoney($amount, $currencyCode);
    }

    public function createMoneyFromRate(array $rateData): Money
    {
        $amount = (string) ($rateData['rateCalculatedRaw'] ?? 0);
        return $this->createMoney($amount);
    }

    public function zero(?string $currencyCode = null): Money
    {
        $currency = $currencyCode
            ? $this->getCurrencyFromCode($currencyCode)
            : $this->currency;

        return Money::zero($currency);
    }

    // ─── Money Normalization ─────────────────────────────────────

    public function normalizeMoney(Money $money): Money
    {
        return Money::of(
            $money->getAmount(),
            $money->getCurrency(),
            $this->getContext(),
        );
    }

    /**
     * @param Money[] $monies
     *
     * @return Money[]
     */
    public function normalizeMonies(array $monies): array
    {
        $context = $this->getContext();

        return array_map(
            fn (Money $m) => Money::of($m->getAmount(), $m->getCurrency(), $context),
            $monies,
        );
    }

    // ─── Safe Money Operations ──────────────────────────────────

    public function addMoney(Money $first, Money $second): Money
    {
        $first = $this->normalizeMoney($first);
        $second = $this->normalizeMoney($second);

        return $first->plus($second);
    }

    public function subtractMoney(Money $first, Money $second): Money
    {
        $first = $this->normalizeMoney($first);
        $second = $this->normalizeMoney($second);

        return $first->minus($second);
    }

    public function multiplyMoney(Money $money, int|float|string $multiplier): Money
    {
        $money = $this->normalizeMoney($money);
        return $money->multipliedBy($multiplier);
    }

    public function divideMoney(Money $money, int|float|string $divisor): Money
    {
        $money = $this->normalizeMoney($money);
        return $money->dividedBy($divisor);
    }

    /**
     * @param Money[] $monies
     */
    public function sumMoney(array $monies): Money
    {
        if (empty($monies)) {
            return $this->zero();
        }

        // Check currency consistency
        $currency = $monies[0]->getCurrency();
        $currencyCode = $currency->getCurrencyCode();

        foreach ($monies as $money) {
            if ($money->getCurrency()->getCurrencyCode() !== $currencyCode) {
                throw CurrencyMismatchException::currencyMismatch(
                    $currency,
                    $money->getCurrency(),
                );
            }
        }

        // Normalize all to same context
        $normalized = $this->normalizeMonies($monies);

        $total = $normalized[0];
        for ($i = 1; $i < count($normalized); $i++) {
            $total = $total->plus($normalized[$i]);
        }

        return $total;
    }

    /**
     * Alias for sumMoney() - kept for backward compatibility.
     *
     * @deprecated Use sumMoney() or sum() instead
     *
     * @param Money[] $monies
     */
    public function sumMoneyArray(array $monies): Money
    {
        return $this->sumMoney($monies);
    }

    /**
     * Sum Money objects using Rational (safe for any context).
     *
     * @param Money[] $monies
     */
    public function sumMoneyRational(array $monies): Money
    {
        if (empty($monies)) {
            return $this->zero();
        }

        $total = $monies[0];
        for ($i = 1; $i < count($monies); $i++) {
            $total = $total->plus($monies[$i]->toRational());
        }

        return $total;
    }

    /**
     * Sum items from an array.
     */
    public function sumItems(
        array $items,
        string $priceKey = 'price',
        string $quantityKey = 'quantity',
        ?string $currencyCode = null,
    ): Money {
        $total = $this->zero($currencyCode);

        foreach ($items as $item) {
            $price = $item[$priceKey] ?? '0';
            $quantity = (int) ($item[$quantityKey] ?? 1);

            try {
                $money = $this->createMoney($price, $currencyCode);
                $total = $total->plus($money->multipliedBy($quantity)->toRational());
            } catch (MathException $e) {
                throw new RuntimeException(
                    sprintf('Error processing item with price: %s', $price),
                    0,
                    $e,
                );
            }
        }

        return $total;
    }

    // ─── Alias Methods for Convenience ──────────────────────────

    /**
     * Alias for addMoney().
     */
    public function add(Money $first, Money $second): Money
    {
        return $this->addMoney($first, $second);
    }

    /**
     * Alias for subtractMoney().
     */
    public function subtract(Money $first, Money $second): Money
    {
        return $this->subtractMoney($first, $second);
    }

    /**
     * Alias for sumMoney().
     */
    public function sum(array $monies): Money
    {
        return $this->sumMoney($monies);
    }

    // ─── Comparison Methods ─────────────────────────────────────

    public function compare(Money $first, Money $second): int
    {
        return $first->compareTo($second);
    }

    public function equals(Money $first, Money $second): bool
    {
        return $first->isEqualTo($second);
    }

    public function isZero(Money $money): bool
    {
        return $money->isZero();
    }

    public function isPositive(Money $money): bool
    {
        return $money->isPositive();
    }

    public function isNegative(Money $money): bool
    {
        return $money->isNegative();
    }

    // ─── Formatting Methods ─────────────────────────────────────

    public function format(Money $money): string
    {
        $amount = (float) $this->getAmount($money);
        $currencyCode = $money->getCurrency()->getCurrencyCode();
        return $this->regionContext->formatCurrency($amount, $currencyCode);
    }

    public function formatAmount(int|float|string|null $amount, ?string $currencyCode = null): string
    {
        $money = $this->createMoney($amount, $currencyCode);
        return $this->format($money);
    }

    public function parse(string $amount, ?string $currencyCode = null): Money
    {
        $numberFormat = $this->regionContext->getNumberFormat();

        $cleaned = preg_replace('/[^0-9,.]/', '', $amount);

        if (isset($numberFormat['decimal_separator']) && $numberFormat['decimal_separator'] === ',') {
            $cleaned = str_replace(',', '.', $cleaned);
        }

        $thousandsSep = $numberFormat['thousands_separator'] ?? ',';
        if ($thousandsSep !== '' && $thousandsSep !== '.') {
            $cleaned = str_replace($thousandsSep, '', $cleaned);
        }

        try {
            return $this->createMoney($cleaned, $currencyCode);
        } catch (MathException $e) {
            throw new InvalidArgumentException(
                sprintf('Invalid amount format: %s', $amount),
                0,
                $e,
            );
        }
    }

    // ─── Getter Methods ─────────────────────────────────────────

    public function getAmount(Money $money): string
    {
        return (string) $money->getAmount();
    }

    public function getAmountFloat(Money $money): float
    {
        return (float) $money->getAmount();
    }

    public function getMinorAmount(Money $money): int
    {
        return $money->getMinorAmount()->toInt();
    }

    public function getCurrency(): Currency
    {
        return $this->currency;
    }

    public function getCurrencyCode(): string
    {
        return $this->currency->getCurrencyCode();
    }

    public function getCurrencySymbol(): ?string
    {
        return $this->currencyCodeProvider->getCurrencySymbol($this->getCurrencyCode());
    }

    public function getNumberFormat(): array
    {
        return $this->regionContext->getNumberFormat();
    }

    public function getContextType(): string
    {
        return $this->contextType;
    }

    // ─── Private Helper Methods ─────────────────────────────────

    /**
     * Get the context instance.
     */
    private function getContext(?string $contextType = null): Context
    {
        $type = $contextType ?? $this->contextType;

        return match ($type) {
            'custom' => new CustomContext(self::DEFAULT_CUSTOM_CONTEXT_SCALE),
            'default' => new DefaultContext(),
            default => new AutoContext(),
        };
    }

    private function floatToString(float $value): string
    {
        $string = (string) $value;

        if (strpos($string, 'E') !== false || strpos($string, 'e') !== false) {
            $string = number_format($value, 10, '.', '');
        }

        return rtrim(rtrim($string, '0'), '.');
    }

    private function getCurrencyFromCode(string $currencyCode): Currency
    {
        $key = strtoupper($currencyCode);

        if (!isset($this->currencyCache[$key])) {
            if (!$this->currencyCodeProvider->isValidCurrency($key)) {
                throw new InvalidArgumentException(
                    sprintf('Invalid currency code: "%s"', $key),
                );
            }
            $this->currencyCache[$key] = Currency::of($key);
        }

        return $this->currencyCache[$key];
    }
}