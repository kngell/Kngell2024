<?php

declare(strict_types=1);

use Brick\Money\Money;

final class CartSummaryDTO
{
    public function __construct(
        public readonly Money $subtotal,
        public readonly Money $tax,
        public readonly Money $shipping,
        public readonly Money $discount,
        public readonly Money $total,
        public readonly array $shippingMethods = [],
        public readonly ?array $selectedShippingMethod = null,
        public readonly int $itemCount = 0,
        public readonly array $items = [],
        public readonly string $currency = 'EUR',
    ) {
    }

    public function getFormattedSubtotal(MoneyFormatter $formatter): string
    {
        return $formatter->format($this->subtotal);
    }

    public function getFormattedTax(MoneyFormatter $formatter): string
    {
        return $formatter->format($this->tax);
    }

    public function getFormattedShipping(MoneyFormatter $formatter): string
    {
        return $formatter->format($this->shipping);
    }

    public function getFormattedDiscount(MoneyFormatter $formatter): string
    {
        return $formatter->format($this->discount);
    }

    public function getFormattedTotal(MoneyFormatter $formatter): string
    {
        return $formatter->format($this->total);
    }

    public function isShippingFree(): bool
    {
        $amount = (float) (string) $this->shipping->getAmount();
        return $amount === 0.0;
    }

    public function hasDiscount(): bool
    {
        $amount = (float) (string) $this->discount->getAmount();
        return $amount > 0;
    }

    public function getShippingMethodName(): ?string
    {
        return $this->selectedShippingMethod['name'] ?? null;
    }

    public function getShippingDeliveryEstimate(): ?string
    {
        return $this->selectedShippingMethod['deliveryEstimate'] ?? null;
    }

    public function toArray(): array
    {
        return [
            'subtotal' => [
                'raw' => (float) (string) $this->subtotal->getAmount(),
                'formatted' => null, // Formatting handled by MoneyFormatter
            ],
            'tax' => [
                'raw' => (float) (string) $this->tax->getAmount(),
                'formatted' => null,
            ],
            'shipping' => [
                'raw' => (float) (string) $this->shipping->getAmount(),
                'formatted' => null,
                'is_free' => $this->isShippingFree(),
            ],
            'discount' => [
                'raw' => (float) (string) $this->discount->getAmount(),
                'formatted' => null,
                'has_discount' => $this->hasDiscount(),
            ],
            'total' => [
                'raw' => (float) (string) $this->total->getAmount(),
                'formatted' => null,
            ],
            'item_count' => $this->itemCount,
            'currency' => $this->currency,
            'shipping_method' => $this->selectedShippingMethod,
            'items' => $this->items,
        ];
    }
}
