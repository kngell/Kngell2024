<?php

declare(strict_types=1);

use Brick\Money\Money;

final readonly class CartData
{
    public function __construct(
        public array $items,
        public int $totalCount,
        public Money $totalPrice,
        private MoneyManager $moneyManager,
    ) {
    }

    public function getTotalPriceFormatted(?string $locale = null): string
    {
        return $this->moneyManager->format($this->totalPrice);
    }

    public function getTotalPriceAmount(): float
    {
        return (float) $this->moneyManager->getAmount($this->totalPrice);
    }

    public function getTotalPriceWithTax(): Money
    {
        // totalPrice is always tax-inclusive; see CartItem::getTotalPrice()
        return $this->totalPrice;
    }

    public function getTotalPriceWithoutTax(): Money
    {
        $prices = [];
        foreach ($this->items as $item) {
            if ($item instanceof CartItem) {
                $prices[] = $item->getTotalPriceWithoutTax();
            }
        }

        return $this->moneyManager->sumMoney($prices);
    }

    public function getTotalPriceWithoutTaxAmount(): float
    {
        return (float) $this->moneyManager->getAmount($this->getTotalPriceWithoutTax());
    }

    public function getTotalPriceWithoutTaxFormatted(): string
    {
        return $this->moneyManager->format($this->getTotalPriceWithoutTax());
    }

    public function getTotalPriceWithTaxFormatted(): string
    {
        return $this->moneyManager->format($this->getTotalPriceWithTax());
    }

    public function toArray(): array
    {
        return [
            'items' => array_map(
                fn ($item) => $item instanceof CartItem ? $item->toArray() : $item,
                $this->items,
            ),
            'totalCount' => $this->totalCount,
            'totalPrice' => $this->getTotalPriceAmount(),
            'totalPriceFormatted' => $this->getTotalPriceFormatted(),
            'totalPriceWithoutTax' => $this->getTotalPriceWithoutTaxAmount(),
            'totalPriceWithoutTaxFormatted' => $this->getTotalPriceWithoutTaxFormatted(),
            'totalPriceWithTax' => $this->getTotalPriceAmount(),
            'currency' => $this->moneyManager->getCurrencyCode(),
        ];
    }
}
