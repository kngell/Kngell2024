<?php

declare(strict_types=1);

use Brick\Money\Money;

final class MoneyFormat
{
    private readonly Money $money;
    private readonly float $amount;
    private readonly string $currencyCode;

    public function __construct(Money $money)
    {
        $this->money = $money;
        $this->amount = (float) (string) $money->getAmount();
        $this->currencyCode = $money->getCurrency()->getCurrencyCode();
    }

    public function __toString(): string
    {
        return $this->asString();
    }

    public function asMoney(): Money
    {
        return $this->money;
    }

    public function asString(): string
    {
        return (string) $this->money->getAmount();
    }

    public function asFloat(): float
    {
        return $this->amount;
    }

    public function asInt(): int
    {
        return $this->money->getMinorAmount()->toInt();
    }

    public function getCurrency(): string
    {
        return $this->currencyCode;
    }

    public function withCurrency(string $position = 'after'): string
    {
        $amount = $this->asString();

        if ($position === 'before') {
            return $this->currencyCode . ' ' . $amount;
        }

        return $amount . ' ' . $this->currencyCode;
    }

    public function isZero(): bool
    {
        return $this->money->isZero();
    }

    public function isPositive(): bool
    {
        return $this->amount > 0.0;
    }

    public function isNegative(): bool
    {
        return $this->amount < 0.0;
    }

    public function equals(self $other): bool
    {
        return $this->money->isEqualTo($other->asMoney());
    }

    public function compare(self $other): int
    {
        return $this->money->compareTo($other->asMoney());
    }

    public static function fromString(string $amount, string $currency): self
    {
        return new self(Money::of($amount, $currency));
    }

    public static function fromFloat(float $amount, string $currency): self
    {
        return new self(Money::of((string) $amount, $currency));
    }

    public static function fromMinor(int $amount, string $currency): self
    {
        return new self(Money::ofMinor($amount, $currency));
    }
}