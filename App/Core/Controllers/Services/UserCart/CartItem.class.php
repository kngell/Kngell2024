<?php

declare(strict_types=1);

use Brick\Money\Money;

final class CartItem
{
    private Money $price;
    private ?int $productId = null;
    private ?int $variantId = null;
    private ?string $sku = null;
    private ?string $description = null;
    private ?float $taxRate = null;
    private ?Money $taxAmount = null;
    private ?Money $discountAmount = null;
    private ?array $attributes = null;
    private bool $onSale = false;
    private ?int $discountPercent = null;

    public function __construct(
        private int|string $itemId,
        private int $quantity,
        private string $weight,
        private string $name,
        int|float|string|Money $price,
        private readonly MoneyManager $moneyManager,
        private readonly TaxManager $taxManager,
        private ?string $imageUrl = null,
        private ?string $imageAlt = null,
        private ?string $category = null,
        private ?string $currencyCode = null,
        private ?bool $includesTax = null,
        ?int $productId = null,
        ?int $variantId = null,
        ?string $sku = null,
        ?string $description = null,
        ?float $taxRate = null,
        ?Money $taxAmount = null,
        ?Money $discountAmount = null,
        ?array $attributes = null,
        bool $onSale = false,
        ?int $discountPercent = null,
    ) {
        $this->includesTax = $includesTax ?? $this->taxManager->shouldPriceIncludeTax();
        $this->productId = $productId;
        $this->variantId = $variantId;
        $this->sku = $sku;
        $this->description = $description;
        $this->taxRate = $taxRate ?? $this->taxManager->getTaxRateAsFloat();
        $defaultCurrencyCode = $this->moneyManager->getCurrencyCode();
        $this->taxAmount = $taxAmount ?? Money::zero($currencyCode ?? $defaultCurrencyCode);
        $this->discountAmount = $discountAmount ?? Money::zero($currencyCode ?? $defaultCurrencyCode);
        $this->attributes = $attributes ?? [];
        $this->onSale = $onSale;
        $this->discountPercent = $discountPercent;

        if ($price instanceof Money) {
            $this->price = $price;
        } else {
            $this->price = $this->moneyManager->createMoney($price, $this->currencyCode);
        }
    }

    // ─── Getters ──────────────────────────────────────────────

    public function getItemId(): int|string
    {
        return $this->itemId;
    }

    public function getProductId(): ?int
    {
        return $this->productId ?? $this->itemId;
    }

    public function getVariantId(): ?int
    {
        return $this->variantId;
    }

    public function getSku(): ?string
    {
        return $this->sku;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getPrice(): ?string
    {
        return $this->price->getAmount()->toString();
    }

    public function getPriceFormatted(): string
    {
        return $this->moneyManager->format($this->price);
    }

    public function getPriceWithTax(): Money
    {
        if ($this->includesTax) {
            return $this->price;
        }
        return $this->taxManager->addTax($this->price);
    }

    public function getPriceWithTaxFormatted(): string
    {
        return $this->moneyManager->format($this->getPriceWithTax());
    }

    public function getPriceWithoutTax(): Money
    {
        if (!$this->includesTax) {
            return $this->price;
        }
        return $this->taxManager->removeTax($this->price);
    }

    public function getPriceWithoutTaxFormatted(): string
    {
        return $this->moneyManager->format($this->getPriceWithoutTax());
    }

    public function includesTax(): bool
    {
        return $this->includesTax;
    }

    public function getTotalPrice(): Money
    {
        $price = $this->getPriceWithTax();
        return $price->multipliedBy($this->quantity);
    }

    public function getTotalPriceWithoutTax(): Money
    {
        return $this->getPriceWithoutTax()->multipliedBy($this->quantity);
    }

    public function getTotalPriceFormatted(): string
    {
        return $this->moneyManager->format($this->getTotalPrice());
    }

    public function getTotalPriceWithoutTaxFormatted(): string
    {
        return $this->moneyManager->format($this->getTotalPriceWithoutTax());
    }

    public function getTaxRate(): float
    {
        return $this->taxRate ?? 0.0;
    }

    public function getTaxAmount(): Money
    {
        return $this->taxAmount ?? Money::zero($this->price->getCurrency()->getCurrencyCode());
    }

    public function getDiscountAmount(): Money
    {
        return $this->discountAmount ?? Money::zero($this->price->getCurrency()->getCurrencyCode());
    }

    public function getAttributes(): array
    {
        return $this->attributes ?? [];
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function getImageAlt(): ?string
    {
        return $this->imageAlt;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function getWeight(): string
    {
        return $this->weight;
    }

    public function isOnSale(): bool
    {
        return $this->onSale;
    }

    public function getDiscountPercent(): ?int
    {
        return $this->discountPercent;
    }

    public function setQuantity(int $quantity): self
    {
        $this->quantity = $quantity;
        return $this;
    }

    public function toArray(): array
    {
        return [
            'itemId' => $this->itemId,
            'productId' => $this->productId,
            'variantId' => $this->variantId,
            'sku' => $this->sku,
            'quantity' => $this->quantity,
            'weight' => $this->weight,
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->moneyManager->getAmount($this->price),
            'priceFormatted' => $this->getPriceFormatted(),
            'priceWithTax' => $this->moneyManager->getAmount($this->getPriceWithTax()),
            'priceWithTaxFormatted' => $this->getPriceWithTaxFormatted(),
            'priceWithoutTax' => $this->moneyManager->getAmount($this->getPriceWithoutTax()),
            'priceWithoutTaxFormatted' => $this->getPriceWithoutTaxFormatted(),
            'totalPrice' => $this->moneyManager->getAmount($this->getTotalPrice()),
            'totalPriceFormatted' => $this->getTotalPriceFormatted(),
            'totalPriceWithoutTax' => $this->moneyManager->getAmount($this->getTotalPriceWithoutTax()),
            'totalPriceWithoutTaxFormatted' => $this->getTotalPriceWithoutTaxFormatted(),
            'includesTax' => $this->includesTax,
            'taxRate' => $this->taxRate,
            'taxAmount' => $this->moneyManager->getAmount($this->getTaxAmount()),
            'discountAmount' => $this->moneyManager->getAmount($this->getDiscountAmount()),
            'attributes' => $this->attributes,
            'currency' => $this->price->getCurrency()->getCurrencyCode(),
            'imageUrl' => $this->imageUrl,
            'imageAlt' => $this->imageAlt,
            'category' => $this->category,
            'onSale' => $this->onSale,
            'discountPercent' => $this->discountPercent,
        ];
    }

    public static function fromArray(
        array $data,
        MoneyManager $moneyManager,
        TaxManager $taxManager,
    ): self {
        $defaultCurrencyCode = $moneyManager->getCurrencyCode();
        return new self(
            itemId: (int) $data['itemId'],
            quantity: (int) ($data['quantity'] ?? 1),
            weight: (string) ($data['weight'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            price: $data['price'] ?? 0,
            moneyManager: $moneyManager,
            taxManager: $taxManager,
            imageUrl: $data['imageUrl'] ?? null,
            currencyCode: $data['currency'] ?? null,
            includesTax: $data['includesTax'] ?? null,
            productId: isset($data['productId']) ? (int) $data['productId'] : null,
            variantId: isset($data['variantId']) ? (int) $data['variantId'] : null,
            sku: $data['sku'] ?? null,
            description: $data['description'] ?? null,
            taxRate: isset($data['taxRate']) ? (float) $data['taxRate'] : null,
            taxAmount: isset($data['taxAmount'])
                ? $moneyManager->createMoney($data['taxAmount'], $data['currency'] ?? $defaultCurrencyCode)
                : null,
            discountAmount: isset($data['discountAmount'])
                ? $moneyManager->createMoney($data['discountAmount'], $data['currency'] ?? $defaultCurrencyCode)
                : null,
            attributes: $data['attributes'] ?? $data['variant_data'] ?? null,
            onSale: (bool) ($data['onSale'] ?? false),
            discountPercent: isset($data['discountPercent']) ? (int) $data['discountPercent'] : null,
        );
    }
}