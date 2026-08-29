<?php

declare(strict_types=1);

enum PaymentAttemptStatus: string
{
    public function isFinal(): bool
    {
        return in_array($this, [
            self::CONFIRMED,
            self::FAILED,
            self::CANCELED,
        ], true);
    }

    /**
     * Maps Stripe PaymentIntent status to our internal status.
     */
    public static function fromStripeStatus(string $stripeStatus): self
    {
        return match ($stripeStatus) {
            'requires_payment_method', 'requires_confirmation', 'requires_action', 'processing' => self::CREATED,
            'succeeded' => self::CONFIRMED,
            'failed' => self::FAILED,
            'canceled' => self::CANCELED,
            default => self::CREATED,
        };
    }
    case CREATED = 'created';
    case CONFIRMED = 'confirmed';
    case FAILED = 'failed';
    case CANCELED = 'canceled';
}