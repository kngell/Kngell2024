<?php

declare(strict_types=1);

final class CheckoutStepProcessor
{
    public function __construct(
        private readonly CheckoutValidator $checkoutValidator,
        private readonly CheckoutShippingService $shippingService,
    ) {
    }

    public function sanitize(string $step, array $data): array
    {
        $this->checkoutValidator->assertValidStep($step);

        return $this->sanitizeStepData($step, $data);
    }

    public function computeVerdict(string $step, array $mergedData, ?CheckoutState $state = null): array
    {
        $this->checkoutValidator->assertValidStep($step);
        $dataToValidate = $mergedData;
        if (($mergedData['payment_method'] ?? null) === 'card') {
            $dataToValidate = [
                'payment_method' => $mergedData['payment_method'],
                'payment_details' => $mergedData['payment_details'] ?? [],
            ];
        }

        // First, run the standard validation
        $validationResult = $this->checkoutValidator->validateStep($step, $dataToValidate);

        if (!$validationResult['success']) {
            return [
                'status' => 'incomplete',
                'errors' => $validationResult['errors'],
            ];
        }

        // If validation passes, check business rules
        $errors = [];
        if ($state !== null) {
            $errors = $this->checkBusinessRules($step, $mergedData, $state);
        }

        return [
            'status' => $errors === [] ? 'valid' : 'incomplete',
            'errors' => $errors,
        ];
    }

    public function validateAll(array $data): array
    {
        return $this->checkoutValidator->validateAll($data);
    }

    public function assertValidStep(string $step): void
    {
        $this->checkoutValidator->assertValidStep($step);
    }

    public function getStepFields(string $step): array
    {
        return $this->checkoutValidator->getStepFields($step);
    }

    private function checkBusinessRules(string $step, array $data, CheckoutState $state): array
    {
        switch ($step) {
            case 'step3':
                $methodCode = $data['shippingMethod'] ?? '';
                if ($methodCode !== '') {
                    $availableMethods = $this->shippingService->getShippingMethods($state);
                    foreach ($availableMethods as $method) {
                        if ($method['code'] === $methodCode) {
                            return [];
                        }
                    }
                    return ['shippingMethod' => ['Selected shipping method is not available for your location']];
                }
                break;
            case 'step4':
                $type = $data['payment_method'] ?? '';
                $paymentMethod = PaymentMethod::tryFrom($type);

                if ($paymentMethod === null) {
                    return ['payment_method' => ['Invalid payment method selected']];
                }
                if (!$paymentMethod->exists()) {
                    return ['payment_method' => ['This payment method is not currently supported']];
                }
                return [];
        }

        return [];
    }

    private function validatePaymentMethod(array $data): array
    {
        $errors = [];
        $type = $data['payment_method'] ?? '';

        // Validate payment method exists
        $paymentMethod = PaymentMethod::tryFrom($type);
        if ($paymentMethod === null) {
            $errors['payment_method'] = ['Invalid payment method selected'];
            return $errors;
        }

        // Validate payment method is active/supported
        if (!$paymentMethod->exists()) {
            $errors['payment_method'] = ['This payment method is not currently supported'];
            return $errors;
        }

        // For card payments, validate card brand
        if ($paymentMethod === PaymentMethod::CARD) {
            $cardBrand = $data['card_brand'] ?? '';

            if (empty($cardBrand)) {
                $errors['card_brand'] = ['Card brand is required'];
                return $errors;
            }

            $cardBrandEnum = CardBrand::tryFrom($cardBrand);
            if ($cardBrandEnum === null) {
                $errors['card_brand'] = ['Invalid card brand'];
                return $errors;
            }

            if (!$cardBrandEnum->exists()) {
                $errors['card_brand'] = ['This card brand is not currently supported'];
                return $errors;
            }

            // Validate last4 for card payments
            $last4 = $data['last4'] ?? '';
            if (empty($last4) || !preg_match('/^\d{4}$/', $last4)) {
                $errors['last4'] = ['Valid last 4 digits are required'];
                return $errors;
            }

            // Validate payment token for card payments
            $paymentToken = $data['payment_token'] ?? '';
            if (empty($paymentToken)) {
                $errors['payment_token'] = ['Payment token is required'];
                return $errors;
            }
        }

        return $errors;
    }

    private function sanitizeStepData(string $step, array $data): array
    {
        $sanitized = [];

        switch ($step) {
            case 'step1':
                $sanitized['checkoutType'] = $this->sanitizeString($data['checkoutType'] ?? 'guest');
                break;
            case 'step2':
                $sanitized['shippingAddress'] = isset($data['shippingAddress']) ? (string) $data['shippingAddress'] : null;
                $sanitized['billingSameAsShipping'] = filter_var(
                    $data['billingSameAsShipping'] ?? false,
                    FILTER_VALIDATE_BOOLEAN,
                );
                $sanitized['billingAddress'] = isset($data['billingAddress']) ? (string) $data['billingAddress'] : null;
                break;
            case 'step3':
                $sanitized['shippingMethod'] = $this->sanitizeString($data['shippingMethod'] ?? '');
                $sanitized['isGift'] = filter_var($data['isGift'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $sanitized['giftMessage'] = $this->sanitizeString($data['giftMessage'] ?? '');
                break;
            case 'step4':
                $sanitized = $this->sanitizePaymentDetails($data ?? []);
                break;
            case 'step5':
                $sanitized['termsAccepted'] = filter_var($data['termsAccepted'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $sanitized['marketingConsent'] = filter_var($data['marketingConsent'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $sanitized['reviewedAt'] = time();
                break;
            default:
                $sanitized = $data;
        }

        return $sanitized;
    }

    private function sanitizePaymentDetails(array $data): array
    {
        $paymentMethod = $this->sanitizeString($data['payment_method'] ?? '');
        $sanitized = ['payment_method' => $paymentMethod];

        if ($paymentMethod === 'card') {
            $details = $data['payment_details'] ?? [];
            $sanitized['payment_details'] = [
                'card_number' => preg_replace('/\D/', '', (string) ($details['card_number'] ?? '')),
                'cvv' => preg_replace('/\D/', '', (string) ($details['cvv'] ?? '')),
                'cardholder_name' => $this->sanitizeString($details['cardholder_name'] ?? ''),
                'expiry' => $this->sanitizeString($details['expiry'] ?? ''),
                'save_card' => filter_var($details['save_card'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        return $sanitized;
    }

    private function sanitizeString(string $input): string
    {
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }
}