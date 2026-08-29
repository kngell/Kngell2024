<?php

declare(strict_types=1);

use Brick\Money\Money;

final class CheckoutData
{
    private array $steps = [];
    private ?string $orderNumber = null;
    private ?string $checkoutType = null;
    private ?array $shippingAddress = null;
    private ?array $billingAddress = null;
    private ?string $shippingMethod = null;
    private ?array $paymentMethod = null;
    private ?array $cartData = null;
    private ?Money $subtotal = null;
    private ?Money $shippingCost = null;
    private ?Money $tax = null;
    private ?Money $discount = null;
    private ?Money $total = null;
    private ?string $currency = null;
    private array $metadata = [];
    private ?int $userId = null;
    private ?string $sessionId = null;
    private ?DateTimeImmutable $createdAt = null;
    private ?DateTimeImmutable $updatedAt = null;

    public function __construct(array $data = [])
    {
        $this->steps = $data['steps'] ?? [];
        $this->orderNumber = $data['orderNumber'] ?? null;
        $this->checkoutType = $data['checkoutType'] ?? null;
        $this->shippingAddress = $data['shippingAddress'] ?? null;
        $this->billingAddress = $data['billingAddress'] ?? null;
        $this->shippingMethod = $data['shippingMethod'] ?? null;
        $this->paymentMethod = $data['paymentMethod'] ?? null;
        $this->cartData = $data['cartData'] ?? null;
        $this->subtotal = $data['subtotal'] ?? null;
        $this->shippingCost = $data['shippingCost'] ?? null;
        $this->tax = $data['tax'] ?? null;
        $this->discount = $data['discount'] ?? null;
        $this->total = $data['total'] ?? null;
        $this->currency = $data['currency'] ?? null;
        $this->metadata = $data['metadata'] ?? [];
        $this->userId = $data['userId'] ?? null;
        $this->sessionId = $data['sessionId'] ?? null;
        $this->createdAt = $data['createdAt'] ?? new DateTimeImmutable();
        $this->updatedAt = $data['updatedAt'] ?? new DateTimeImmutable();
    }

    public function toArray(): array
    {
        return [
            'steps' => $this->steps,
            'orderNumber' => $this->orderNumber,
            'checkoutType' => $this->checkoutType,
            'shippingAddress' => $this->shippingAddress,
            'billingAddress' => $this->billingAddress,
            'shippingMethod' => $this->shippingMethod,
            'paymentMethod' => $this->paymentMethod,
            'cartData' => $this->cartData,
            'subtotal' => $this->subtotal,
            'shippingCost' => $this->shippingCost,
            'tax' => $this->tax,
            'discount' => $this->discount,
            'total' => $this->total,
            'currency' => $this->currency,
            'metadata' => $this->metadata,
            'userId' => $this->userId,
            'sessionId' => $this->sessionId,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }

    // Getters
    public function getSteps(): array
    {
        return $this->steps;
    }

    public function getOrderNumber(): ?string
    {
        return $this->orderNumber;
    }

    public function getCheckoutType(): ?string
    {
        return $this->checkoutType;
    }

    public function getShippingAddress(): ?array
    {
        return $this->shippingAddress;
    }

    public function getBillingAddress(): ?array
    {
        return $this->billingAddress;
    }

    public function getShippingMethod(): ?string
    {
        return $this->shippingMethod;
    }

    public function getPaymentMethod(): ?array
    {
        return $this->paymentMethod;
    }

    public function getCartData(): ?array
    {
        return $this->cartData;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getSubtotal(): ?Money
    {
        return $this->subtotal;
    }

    public function getShippingCost(): ?Money
    {
        return $this->shippingCost;
    }

    public function getTax(): ?Money
    {
        return $this->tax;
    }

    public function getDiscount(): ?Money
    {
        return $this->discount;
    }

    public function getTotal(): ?Money
    {
        return $this->total;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getSessionId(): ?string
    {
        return $this->sessionId;
    }

    public function setCreatedAt(DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function setUpdatedAt(DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    // Setters with fluid interface
    public function setSteps(array $steps): self
    {
        $this->steps = $steps;
        return $this;
    }

    public function setOrderNumber(string $orderNumber): self
    {
        $this->orderNumber = $orderNumber;
        return $this;
    }

    public function setCheckoutType(string $checkoutType): self
    {
        $this->checkoutType = $checkoutType;
        return $this;
    }

    public function setShippingAddress(array $address): self
    {
        $this->shippingAddress = $address;
        return $this;
    }

    public function setBillingAddress(array $address): self
    {
        $this->billingAddress = $address;
        return $this;
    }

    public function setShippingMethod(?string $method): self
    {
        $this->shippingMethod = $method;
        return $this;
    }

    public function setPaymentMethod(array $method): self
    {
        $this->paymentMethod = $method;
        return $this;
    }

    public function setCartData(array $cart): self
    {
        $this->cartData = $cart;
        return $this;
    }

    public function setSubtotal(Money $subtotal): self
    {
        $this->subtotal = $subtotal;
        return $this;
    }

    public function setShippingCost(Money $cost): self
    {
        $this->shippingCost = $cost;
        return $this;
    }

    public function setTax(Money $tax): self
    {
        $this->tax = $tax;
        return $this;
    }

    public function setDiscount(Money $discount): self
    {
        $this->discount = $discount;
        return $this;
    }

    public function setTotal(Money $total): self
    {
        $this->total = $total;
        return $this;
    }

    public function setCurrency(string $currency): self
    {
        $this->currency = $currency;
        return $this;
    }

    public function setMetadata(array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function setUserId(int $userId): self
    {
        $this->userId = $userId;
        return $this;
    }

    public function setSessionId(string $sessionId): self
    {
        $this->sessionId = $sessionId;
        return $this;
    }

    // Validation
    public function isComplete(): bool
    {
        return $this->checkoutType !== null &&
               $this->shippingAddress !== null &&
               $this->shippingMethod !== null &&
               $this->paymentMethod !== null &&
               $this->total !== null;
    }

    public function getProgress(): float
    {
        $steps = ['checkoutType', 'shippingAddress', 'shippingMethod', 'paymentMethod'];
        $completed = 0;
        foreach ($steps as $step) {
            if ($this->{'get' . ucfirst($step)}() !== null) {
                $completed++;
            }
        }
        return ($completed / count($steps)) * 100;
    }
}