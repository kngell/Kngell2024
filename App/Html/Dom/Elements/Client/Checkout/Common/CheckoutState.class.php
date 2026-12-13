<?php

declare(strict_types=1);

final class CheckoutState
{
    public function __construct(
        private array $steps = [],

        /** @var array<string, string> step id => 'untouched'|'incomplete'|'valid' */
        private array $stepStatus = [],

        /** @var array<string, array<string, list<string>>> step id => field errors */
        private array $stepErrors = [],
        private ?string $checkoutType = null,
        private ?string $shippingAddress = null,
        private ?string $billingAddress = null,
        private ?string $shippingMethod = null,
        private ?PaymentMethodSelection $paymentMethod = null,
        private ?array $cartData = null,
        private array $metadata = [],
        private ?int $userId = null,
        private ?string $sessionId = null,
        private ?DateTimeImmutable $updatedAt = null,
    ) {
    }

    // ─── Getters ──────────────────────────────────────────────────

    public function getSteps(): array
    {
        return $this->steps;
    }

    public function getStepStatus(string $step): string
    {
        return $this->stepStatus[$step] ?? 'untouched';
    }

    public function getStepErrors(string $step): array
    {
        return $this->stepErrors[$step] ?? [];
    }

    public function getAllStepStatus(): array
    {
        return $this->stepStatus;
    }

    public function getCheckoutType(): ?string
    {
        return $this->checkoutType;
    }

    public function getShippingAddress(): ?string
    {
        return $this->shippingAddress;
    }

    public function getBillingAddress(): ?string
    {
        return $this->billingAddress;
    }

    public function getShippingMethod(): ?string
    {
        return $this->shippingMethod;
    }

    public function getPaymentMethod(): ?PaymentMethodSelection
    {
        return $this->paymentMethod;
    }

    public function getCartData(): ?array
    {
        return $this->cartData;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getSessionId(): ?string
    {
        return $this->sessionId;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    // ─── Setters (fluent) ────────────────────────────────────────

    public function setSteps(array $steps): self
    {
        $this->steps = $steps;
        return $this;
    }

    public function setStepVerdict(string $step, string $status, array $errors = []): self
    {
        $this->stepStatus[$step] = $status;
        $this->stepErrors[$step] = $errors;
        return $this;
    }

    public function clearStepVerdict(string $step): self
    {
        unset($this->stepStatus[$step], $this->stepErrors[$step]);
        return $this;
    }

    public function setCheckoutType(?string $type): self
    {
        $this->checkoutType = $type;
        return $this;
    }

    public function setShippingAddress(?string $address): self
    {
        $this->shippingAddress = $address;
        return $this;
    }

    public function setBillingAddress(?string $address): self
    {
        $this->billingAddress = $address;
        return $this;
    }

    public function setShippingMethod(?string $method): self
    {
        $this->shippingMethod = $method;
        return $this;
    }

    public function setPaymentMethod(?PaymentMethodSelection $method): self
    {
        $this->paymentMethod = $method;
        return $this;
    }

    public function setCartData(?array $cart): self
    {
        $this->cartData = $cart;
        return $this;
    }

    public function setUserId(?int $userId): self
    {
        $this->userId = $userId;
        return $this;
    }

    public function setSessionId(?string $sessionId): self
    {
        $this->sessionId = $sessionId;
        return $this;
    }

    public function setUpdatedAt(DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    // ─── Validation ──────────────────────────────────────────────

    public function isComplete(): bool
    {
        return $this->checkoutType !== null &&
               $this->shippingAddress !== null &&
               $this->shippingMethod !== null &&
               $this->paymentMethod !== null &&
               $this->paymentMethod->isUsable();
    }

    public function getProgress(): float
    {
        $completed = 0;
        $checks = [
            $this->checkoutType !== null,
            $this->shippingAddress !== null,
            $this->shippingMethod !== null,
            $this->paymentMethod !== null,
        ];
        foreach ($checks as $isDone) {
            if ($isDone) {
                $completed++;
            }
        }
        return ($completed / count($checks)) * 100;
    }

    public function toArray(): array
    {
        return [
            'steps' => $this->steps,
            'stepStatus' => $this->stepStatus,
            'stepErrors' => $this->stepErrors,
            'checkoutType' => $this->checkoutType,
            'shippingAddress' => $this->shippingAddress,
            'billingAddress' => $this->billingAddress,
            'shippingMethod' => $this->shippingMethod,
            'paymentMethod' => $this->paymentMethod?->toArray(),
            'cartData' => $this->cartData,
            'metadata' => $this->metadata,
            'userId' => $this->userId,
            'sessionId' => $this->sessionId,
            'updatedAt' => $this->updatedAt?->format('Y-m-d H:i:s'),
            'progress' => $this->getProgress(),
            'isComplete' => $this->isComplete(),
        ];
    }

    /**
     * @param array $metadata
     *
     * @return CheckoutState
     */
    public function setMetadata(array $metadata): CheckoutState
    {
        $this->metadata = $metadata;

        return $this;
    }

    /**
     * @return array
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public static function fromArray(array $data): self
    {
        try {
            $updatedAt = isset($data['updatedAt'])
                ? new DateTimeImmutable($data['updatedAt'])
                : new DateTimeImmutable();
            return new self(
                steps: $data['steps'] ?? [],
                stepStatus: $data['stepStatus'] ?? [],
                stepErrors: $data['stepErrors'] ?? [],
                checkoutType: $data['checkoutType'] ?? null,
                shippingAddress: $data['shippingAddress'] ?? null,
                billingAddress: $data['billingAddress'] ?? null,
                shippingMethod: $data['shippingMethod'] ?? null,
                paymentMethod: self::hydratePaymentMethod($data['paymentMethod'] ?? null),
                cartData: $data['cartData'] ?? null,
                metadata: $data['metadata'] ?? [],
                userId: $data['userId'] ?? null,
                sessionId: $data['sessionId'] ?? null,
                updatedAt: $updatedAt,
            );
        } catch (TypeError |InvalidArgumentException $e) {
            // log + return fresh state rather than fatal
            return new self();
        }
    }

    private static function hydratePaymentMethod(?array $data): ?PaymentMethodSelection
    {
        if ($data === null) {
            return null;
        }
        try {
            return PaymentMethodSelection::fromArray($data);
        } catch (InvalidArgumentException $e) {
            return null; // corrupted persisted payment data — drop just this field, not the whole state
        }
    }
}