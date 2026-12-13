<?php

declare(strict_types=1);

final class PaymentMethodSelection
{
    // Explicitly forbid sensitive fields
    private const FORBIDDEN_FIELDS = ['cardNumber', 'cvv', 'pan', 'card_number', 'cvv2'];
    private const TOKEN_PATTERN = '/^(tok|pi|pm|src|pay_|sb_)[a-zA-Z0-9_\-]{16,64}$/';

    public function __construct(
        public readonly PaymentMethod $type,
        public readonly ?CardBrand $cardBrand = null,
        public readonly ?string $last4 = null,
        public readonly ?string $paymentToken = null,
    ) {
        $this->validate();
    }

    public function isValid(): bool
    {
        try {
            $this->validate();
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function isUsable(): bool
    {
        // Non-card methods (paypal/applepay/googlepay) are considered usable
        // once selected — their own redirect/gateway flow governs actual
        // payment. Card requires a real token before it can be charged.
        return $this->type !== PaymentMethod::CARD || $this->paymentToken !== null;
    }

    public function toArray(): array
    {
        return array_filter([
            'type' => $this->type->value,
            'cardBrand' => $this->cardBrand?->value,
            'last4' => $this->last4,
            'paymenToken' => $this->paymentToken,
        ], fn ($value) => $value !== null);
    }

    public function getPaymentMethod(): PaymentMethod
    {
        return $this->type;
    }

    public function isCardPayment(): bool
    {
        return $this->type === PaymentMethod::CARD;
    }

    public function isDigitalWallet(): bool
    {
        return $this->type->isDigitalWallet();
    }

    public function getPaymentToken(): ?string
    {
        return $this->paymentToken;
    }

    private function validate(): void
    {
        // Validate payment method exists/is active
        if (!$this->type->exists()) {
            throw new DomainException(
                "Payment method {$this->type->value} is not currently supported",
            );
        }

        // Validate card brand exists/is active if provided
        if ($this->cardBrand !== null && !$this->cardBrand->exists()) {
            throw new DomainException(
                "Card brand {$this->cardBrand->value} is not currently supported",
            );
        }

        // Validate payment token format
        if ($this->paymentToken !== null && !preg_match(self::TOKEN_PATTERN, $this->paymentToken)) {
            throw new InvalidArgumentException('Invalid payment token format');
        }

        // Validate card payment requirements
        if ($this->type === PaymentMethod::CARD) {
            if ($this->paymentToken === null) {
                throw new DomainException('Payment token required for card payments');
            }
            if ($this->cardBrand === null) {
                throw new DomainException('Card brand required for card payments');
            }
            if ($this->last4 === null || !preg_match('/^\d{4}$/', $this->last4)) {
                throw new DomainException('Valid last4 digits required for card payments');
            }
        }

        // Digital wallets don't need card-specific data
        if ($this->type->isDigitalWallet() && ($this->cardBrand !== null || $this->last4 !== null)) {
            throw new DomainException('Card data not required for digital wallet payments');
        }
    }

    public static function from(
        PaymentMethod $type,
        ?CardBrand $cardBrand = null,
        ?string $last4 = null,
        ?string $paymentToken = null,
    ): self {
        return new self(
            type: $type,
            cardBrand: $cardBrand,
            last4: $last4,
            paymentToken: $paymentToken,
        );
    }

    public static function fromArray(array $data): self
    {
        $type = $data['type'] ?? null;

        // Handle string type or PaymentMethod enum
        if (is_string($type)) {
            $paymentMethod = PaymentMethod::tryFrom($type);
            if ($paymentMethod === null) {
                throw new InvalidArgumentException("Invalid payment method type: {$type}");
            }
            $type = $paymentMethod;
        }

        if (!$type instanceof PaymentMethod) {
            throw new InvalidArgumentException('Type must be a PaymentMethod instance or valid string');
        }

        // Handle card brand if provided
        $cardBrand = null;
        if (isset($data['card_brand'])) {
            if (is_string($data['card_brand'])) {
                $cardBrand = CardBrand::tryFrom($data['card_brand']);
                if ($cardBrand === null) {
                    throw new InvalidArgumentException("Invalid card brand: {$data['card_brand']}");
                }
            } elseif ($data['card_brand'] instanceof CardBrand) {
                $cardBrand = $data['card_brand'];
            } else {
                throw new InvalidArgumentException('Card brand must be a CardBrand instance or valid string');
            }
        }

        return self::from(
            type: $type,
            cardBrand: $cardBrand,
            last4: $data['last4'] ?? null,
            paymentToken: $data['payment_token'] ?? null,
        );
    }

    public static function fromString(
        string $type,
        ?string $cardBrand = null,
        ?string $last4 = null,
        ?string $paymentToken = null,
    ): self {
        // Validate payment method
        $paymentMethod = PaymentMethod::tryFrom($type);
        if ($paymentMethod === null) {
            throw new InvalidArgumentException("Invalid payment method type: {$type}");
        }

        // Validate card brand if provided
        $cardBrandEnum = null;
        if ($cardBrand !== null) {
            $cardBrandEnum = CardBrand::tryFrom($cardBrand);
            if ($cardBrandEnum === null) {
                throw new InvalidArgumentException("Invalid card brand: {$cardBrand}");
            }
        }

        return self::from(
            type: $paymentMethod,
            cardBrand: $cardBrandEnum,
            last4: $last4,
            paymentToken: $paymentToken,
        );
    }

    // Helper to create from detected card number
    public static function fromCardNumber(
        string $cardNumber,
        string $paymentToken,
    ): self {
        $cardBrand = CardBrand::fromNumber($cardNumber);

        if ($cardBrand === null) {
            throw new InvalidArgumentException('Could not detect card brand from number');
        }

        if (!$cardBrand->exists()) {
            throw new DomainException("Detected card brand {$cardBrand->value} is not currently supported");
        }

        return self::from(
            type: PaymentMethod::CARD,
            cardBrand: $cardBrand,
            last4: substr(preg_replace('/\D/', '', $cardNumber), -4),
            paymentToken: $paymentToken,
        );
    }
}