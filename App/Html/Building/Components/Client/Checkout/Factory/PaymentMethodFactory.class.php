<?php

declare(strict_types=1);

class PaymentMethodFactory
{
    private static string $environment = 'development';

    public static function setEnvironment(string $environment): void
    {
        self::$environment = $environment;
    }

    /**
     * @return array<PaymentMethodDto>
     */
    public static function createDefaultPaymentMethods(): array
    {
        return [
            self::createCardMethod(),
            self::createPayPalMethod(),
            self::createApplePayMethod(),
            self::createGooglePayMethod(),
        ];
    }

    public static function createCardMethod(): PaymentMethodDto
    {
        $fields = CheckoutPaymentConfig::getCardFields(self::$environment);

        return PaymentMethodDto::createCard(
            id: 'card',
            label: 'Credit / Debit Card',
            value: PaymentMethod::CARD->value,
            icons: ['icon-visa', 'icon-mastercard', 'icon-google-pay'],
            isDefault: true,
            fields: $fields,
            description: 'Pay securely with your credit or debit card',
        );
    }

    public static function createDevelopmentCardMethod(): PaymentMethodDto
    {
        return PaymentMethodDto::createCard(
            id: 'card',
            label: 'Credit / Debit Card (Dev)',
            value: PaymentMethod::CARD->value,
            icons: ['icon-visa', 'icon-mastercard', 'icon-google-pay'],
            isDefault: true,
            fields: CheckoutPaymentConfig::createDevelopmentCardFields(),
            description: 'Development mode - full card fields visible',
        );
    }

    public static function createSecureCardMethod(): PaymentMethodDto
    {
        return PaymentMethodDto::createCard(
            id: 'card',
            label: 'Credit / Debit Card',
            value: PaymentMethod::CARD->value,
            icons: ['icon-visa', 'icon-mastercard', 'icon-google-pay'],
            isDefault: true,
            fields: CheckoutPaymentConfig::createSecureCardFields(),
            description: 'Pay securely with your credit or debit card',
        );
    }

    public static function createPayPalMethod(): PaymentMethodDto
    {
        return PaymentMethodDto::createSimple(
            id: 'paypal',
            label: 'PayPal',
            value: PaymentMethod::PAYPAL->value,
            content: 'After clicking <strong>Complete Purchase</strong>, you\'ll be redirected to PayPal to complete your payment.',
            icons: ['icon-paypal'],
            isDefault: false,
            description: 'Fast and secure checkout with PayPal',
        );
    }

    public static function createApplePayMethod(): PaymentMethodDto
    {
        return PaymentMethodDto::createSimple(
            id: 'applepay',
            label: 'Apple Pay',
            value: PaymentMethod::APPLE_PAY->value,
            content: 'Complete your purchase securely using Apple Pay.',
            icons: ['icon-apple-pay'],
            isDefault: false,
            description: 'Pay quickly and securely with Apple Pay',
        );
    }

    public static function createGooglePayMethod(): PaymentMethodDto
    {
        return PaymentMethodDto::createSimple(
            id: 'googlepay',
            label: 'Google Pay',
            value: PaymentMethod::GOOGLE_PAY->value,
            content: 'Complete your purchase securely using Google Pay.',
            icons: ['icon-google-pay'],
            isDefault: false,
            description: 'Pay quickly and securely with Google Pay',
        );
    }
}