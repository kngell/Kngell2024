<?php

declare(strict_types=1);

use Brick\Money\Money;

final class UserCartItemService
{
    private ?CartData $cartData = null;

    public function __construct(
        private readonly CartService $cartService,
        private readonly ObfuscatorManager $obfuscator,
        private readonly MoneyManager $moneyManager,
        private readonly TaxManager $taxManager,
    ) {
    }

    public function addItem(int|string $productId, int $quantity = 1, array $productData = []): CartData
    {
        $productId = $this->resolveProductId($productId);
        $result = $this->cartService->addItem($productId, $quantity, $productData);

        if (!$result->isSuccess()) {
            throw new RuntimeException($result->error ?? 'Failed to add item');
        }
        return $this->refresh();
    }

    public function removeItem(int|string $productId): CartData
    {
        $productId = $this->resolveProductId($productId);
        $result = $this->cartService->removeItem($productId);

        if (!$result->isSuccess()) {
            throw new RuntimeException($result->error ?? 'Failed to remove item');
        }

        return $this->refresh();
    }

    public function updateQuantity(int|string $productId, int $quantity): CartData
    {
        $productId = $this->resolveProductId($productId);
        $result = $this->cartService->updateQuantity($productId, $quantity);

        if (!$result->isSuccess()) {
            throw new RuntimeException($result->error ?? 'Failed to update quantity');
        }

        return $this->refresh();
    }

    public function clearCart(): CartData
    {
        $result = $this->cartService->clearCart();

        if (!$result->isSuccess()) {
            throw new RuntimeException($result->error ?? 'Failed to clear cart');
        }

        return $this->refresh();
    }

    public function deleteCart(): void
    {
        $result = $this->cartService->deleteCart();

        if (!$result->isSuccess()) {
            throw new RuntimeException($result->error ?? 'Failed to delete cart');
        }

        $this->cartData = null;
    }

    public function getCartData(): CartData
    {
        return $this->cartData ??= $this->cartService->getCartData();
    }

    public function getCartCount(): int
    {
        if ($this->cartData !== null) {
            return $this->cartData->totalCount;
        }

        return $this->cartService->getCartCount();
    }

    public function mergeOnLogin(int $userId, string $sessionId): CartOperationResult
    {
        $result = $this->cartService->mergeOnLogin($userId, $sessionId);

        if ($result->isSuccess()) {
            $this->cartData = null;
        }

        return $result;
    }

    public function formatCartData(CartData $cartData): array
    {
        return [
            'totalCount' => $cartData->totalCount,
            'totalPrice' => $this->moneyManager->getAmount($cartData->totalPrice),
            'totalPriceFormatted' => $this->moneyManager->format($cartData->totalPrice),
            'totalPriceWithoutTax' => $this->moneyManager->getAmount($cartData->getTotalPriceWithoutTax()),
            'totalPriceWithoutTaxFormatted' => $cartData->getTotalPriceWithoutTaxFormatted(),
            'taxAmount' => $this->moneyManager->getAmount(
                $this->moneyManager->subtractMoney(
                    $cartData->totalPrice,
                    $cartData->getTotalPriceWithoutTax(),
                ),
            ),
            'currency' => $this->moneyManager->getCurrencyCode(),
            'currencySymbol' => $this->moneyManager->getCurrencySymbol(),
            'items' => array_map(
                fn ($item) => $item instanceof CartItem ? $item->toArray() : $item,
                $cartData->items,
            ),
        ];
    }

    public function getCurrencyCode(): string
    {
        return $this->moneyManager->getCurrencyCode();
    }

    public function getCart(): CartCollection
    {
        return $this->cartService->getCurrentCart();
    }

    public function itemCount(): int
    {
        return $this->getCartCount();
    }

    public function isEmpty(): bool
    {
        return $this->getCartCount() === 0;
    }

    public function getSubtotal(): Money
    {
        return $this->getTotalPriceWithoutTax();
    }

    public function getTaxAmount(): Money
    {
        return $this->moneyManager->subtractMoney(
            $this->getTotalPrice(),
            $this->getTotalPriceWithoutTax(),
        );
    }

    public function getShippingAmount(): Money
    {
        // Default shipping amount - can be overridden during checkout
        return Money::zero($this->getCurrencyCode());
    }

    public function getDiscountAmount(): Money
    {
        // Default discount amount - can be applied later
        return Money::zero($this->getCurrencyCode());
    }

    public function getAmount(): Money
    {
        return $this->getTotalPrice();
    }

    public function getTotal(): float
    {
        return (float) $this->moneyManager->getAmount($this->getTotalPrice());
    }

    public function getTotalWithTax(): float
    {
        return (float) $this->moneyManager->getAmount($this->getTotalPriceWithTax());
    }

    public function getCurrencySymbol(): string
    {
        return $this->moneyManager->getCurrencySymbol();
    }

    public function getFormattedSubtotal(): string
    {
        return $this->moneyManager->format($this->getSubtotal());
    }

    public function getFormattedTaxAmount(): string
    {
        return $this->moneyManager->format($this->getTaxAmount());
    }

    public function getFormattedShippingAmount(): string
    {
        return $this->moneyManager->format($this->getShippingAmount());
    }

    public function getFormattedDiscountAmount(): string
    {
        return $this->moneyManager->format($this->getDiscountAmount());
    }

    public function getFormattedTotalAmount(): string
    {
        return $this->moneyManager->format($this->getTotalPrice());
    }

    public function getTotalPrice(): Money
    {
        // Always tax-inclusive (contains tax), see CartItem::getTotalPrice()
        return $this->getCartData()->totalPrice;
    }

    public function getTotalPriceWithoutTax(): Money
    {
        return $this->getCartData()->getTotalPriceWithoutTax();
    }

    public function getFormattedTotalPrice(): string
    {
        return $this->moneyManager->format($this->getTotalPrice());
    }

    public function getFormattedTotalPriceWithoutTax(): string
    {
        return $this->moneyManager->format($this->getTotalPriceWithoutTax());
    }

    public function hasItem(int|string $productId): bool
    {
        $productId = $this->resolveProductId($productId);

        foreach ($this->getCartData()->items as $item) {
            if ($item instanceof CartItem && $item->getItemId() === $productId) {
                return true;
            }
        }

        return false;
    }

    public function getItemQuantity(int|string $productId): int
    {
        $productId = $this->resolveProductId($productId);

        foreach ($this->getCartData()->items as $item) {
            if ($item instanceof CartItem && $item->getItemId() === $productId) {
                return $item->getQuantity();
            }
        }

        return 0;
    }

    public function getTotalPriceWithTax(): Money
    {
        // getTotalPrice() is already tax-inclusive
        return $this->getTotalPrice();
    }

    public function getFormattedTotalPriceWithTax(): string
    {
        return $this->moneyManager->format($this->getTotalPriceWithTax());
    }

    private function resolveProductId(int|string $productId): int
    {
        if ($this->obfuscator->isObfuscated($productId)) {
            return $this->obfuscator->deobfuscate($productId)
                ?? throw new InvalidArgumentException('Invalid product identifier');
        }

        if (is_int($productId)) {
            return $productId;
        }

        if (ctype_digit($productId)) {
            return (int) $productId;
        }

        throw new InvalidArgumentException('Invalid product identifier');
    }

    private function refresh(): CartData
    {
        $this->cartData = null;
        return $this->getCartData();
    }
}