<?php

declare(strict_types=1);

class CheckoutPaymentConfig
{
    public static function createDevelopmentCardFields(): array
    {
        return [
            // Card Number
            FormFieldConfig::create(
                name: 'payment_details[card_number]',
                type: 'text',
                label: 'Card Number',
                id: 'card_number',
                placeholder: '1234 5678 9012 3456',
                maxlength: 19,
                required: true,
                attributes: [
                    'autocomplete' => 'cc-number',
                    'pattern' => '[0-9\\s]{14,19}',
                    'data-card-field' => 'true',
                    'data-testid' => 'card-number-input',
                ],
                wrapperClass: ['card-number-wrapper'],
                class: ['card-number-input'],
                hint: 'Visa, Mastercard, Amex accepted',
            ),

            // Cardholder Name
            FormFieldConfig::create(
                name: 'payment_details[cardholder_name]',
                type: 'text',
                label: 'Cardholder Name',
                id: 'cardholder_name',
                placeholder: 'John Doe',
                required: true,
                attributes: [
                    'autocomplete' => 'cc-name',
                    'data-card-field' => 'true',
                ],
                wrapperClass: ['cardholder-name-wrapper'],
                class: ['cardholder-name-input'],
                hint: 'As it appears on your card',
            ),

            // Expiry - Combined field (MM/YY)
            FormFieldConfig::create(
                name: 'payment_details[expiry]',
                type: 'text',
                label: 'Expiry',
                id: 'expiry',
                placeholder: 'MM / YY',
                maxlength: 7,
                required: true,
                attributes: [
                    'autocomplete' => 'cc-exp',
                    'pattern' => '^(0[1-9]|1[0-2])\\s?\\/\\s?([0-9]{2})$',
                    'data-card-field' => 'true',
                    'data-testid' => 'expiry-input',
                ],
                wrapperClass: ['expiry-wrapper'],
                class: ['expiry-input'],
                hint: 'Format: MM/YY',
            ),
            // CVV
            FormFieldConfig::create(
                name: 'payment_details[cvv]',
                type: 'password',
                label: 'CVV',
                id: 'cvv',
                maxlength: 4,
                required: true,
                attributes: [
                    'autocomplete' => 'cc-csc',
                    'pattern' => '[0-9]{3,4}',
                    'data-card-field' => 'true',
                    'data-testid' => 'cvv-input',
                ],
                wrapperClass: ['cvv-wrapper'],
                class: ['cvv-input'],
                hint: '3 digits for Visa/Mastercard, 4 for Amex',
            ),

            // Save Card
            FormFieldConfig::create(
                name: 'payment_details[save_card]',
                type: 'checkbox',
                label: 'Save this card securely for future purchases',
                id: 'save_card',
                defaultValue: '1',
                required: false,
                attributes: [
                    'data-card-field' => 'true',
                    'data-testid' => 'save-card-checkbox',
                ],
                wrapperClass: ['save-card-wrapper'],
                class: ['save-card-input'],
            ),
        ];
    }

    public static function createSecureCardFields(): array
    {
        return [
            // Secure element container (gateway iframe)
            FormFieldConfig::create(
                name: 'card_element_container',
                type: 'secure_element',
                label: 'Card Details',
                id: 'card-element',
                placeholder: 'Card number •• •• •• •• •• ••',
                required: true,
                attributes: [
                    'data-gateway' => 'stripe',
                    'data-secure' => 'true',
                    'data-testid' => 'card-element',
                ],
                wrapperClass: ['secure-element-wrapper'],
                class: ['secure-element-container'],
                hint: 'Your card details are encrypted and never stored on our servers.',
            ),

            // Cardholder Name (display only)
            FormFieldConfig::create(
                name: 'cardholder_name',
                type: 'text',
                label: 'Cardholder Name',
                id: 'cardholder_name',
                required: true,
                attributes: [
                    'autocomplete' => 'cc-name',
                    'readonly' => 'true',
                    'data-display-only' => 'true',
                ],
                wrapperClass: ['display-only-field'],
                class: ['display-only-input'],
                hint: 'As it appears on your card',
            ),

            // Hidden token fields
            FormFieldConfig::create(
                name: 'payment_token',
                type: 'hidden',
                label: '',
                id: 'payment_token',
                attributes: ['data-token-field' => 'true'],
                wrapperClass: ['hidden-field'],
            ),
            FormFieldConfig::create(
                name: 'card_brand',
                type: 'hidden',
                label: '',
                id: 'card_brand',
                attributes: ['data-brand-field' => 'true'],
                wrapperClass: ['hidden-field'],
            ),
            FormFieldConfig::create(
                name: 'last4',
                type: 'hidden',
                label: '',
                id: 'last4',
                attributes: ['data-last4-field' => 'true'],
                wrapperClass: ['hidden-field'],
            ),
            FormFieldConfig::create(
                name: 'expiry_month',
                type: 'hidden',
                label: '',
                id: 'expiry_month',
                attributes: ['data-expiry-month' => 'true'],
                wrapperClass: ['hidden-field'],
            ),
            FormFieldConfig::create(
                name: 'expiry_year',
                type: 'hidden',
                label: '',
                id: 'expiry_year',
                attributes: ['data-expiry-year' => 'true'],
                wrapperClass: ['hidden-field'],
            ),

            // Save Card
            FormFieldConfig::create(
                name: 'save_card',
                type: 'checkbox',
                label: 'Save this card securely for future purchases',
                id: 'save_card',
                defaultValue: '0',
                required: false,
                attributes: ['data-save-card' => 'true'],
                wrapperClass: ['save-card-wrapper'],
                class: ['save-card-input'],
            ),
        ];
    }

    public static function getCardFields(string $environment = 'development'): array
    {
        return match($environment) {
            'production' => self::createSecureCardFields(),
            'development' => self::createDevelopmentCardFields(),
            default => self::createDevelopmentCardFields(),
        };
    }
}