<?php

declare(strict_types=1);

final class CheckoutValidator
{
    public const array STEP_FIELDS = [
        'step1' => ['checkoutType' => null],
        'step2' => ['shippingAddress' => null, 'billingSameAsShipping' => false, 'billingAddress' => null],
        'step3' => ['shippingMethod' => '', 'isGift' => false, 'giftMessage' => ''],
        'step4' => ['payment_method' => ''],
        'step5' => ['termsAccepted' => false, 'marketingConsent' => false],
    ];

    private const array VALID_STEPS = ['step1', 'step2', 'step3', 'step4', 'step5'];

    public function __construct(
        private readonly ValidatorInterface $validator,
    ) {
    }

    public function validateAll(array $data): array
    {
        $errors = [];

        foreach (self::VALID_STEPS as $step) {
            $stepData = $data['steps'][$step] ?? [];

            if (empty($stepData)) {
                continue;
            }

            $result = $this->validateStep($step, $stepData);

            if (!$result['success']) {
                $errors[$step] = $result['errors'];
            }
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors' => $errors,
            ];
        }

        return ['success' => true];
    }

    public function validateStep(string $step, array $stepData = []): array
    {
        // Validate the step is valid
        if (!in_array($step, self::VALID_STEPS, true)) {
            return [
                'success' => false,
                'errors' => ['step' => "Invalid step: {$step}"],
            ];
        }

        // Check if there's data to validate
        if (empty($stepData)) {
            return [
                'success' => false,
                'errors' => ['step' => "No data provided for {$step}"],
            ];
        }

        // Seed missing fields with defaults so validation rules run correctly
        $seededInput = array_merge(self::STEP_FIELDS[$step] ?? [], $stepData);

        $validationResult = $this->validator->validate(
            $seededInput,
            'checkoutRules',
            null,
        );

        if (!$validationResult->isValid()) {
            return [
                'success' => false,
                'errors' => $validationResult->getErrors(),
            ];
        }

        return ['success' => true];
    }

    public function assertValidStep(string $step): void
    {
        if (!in_array($step, self::VALID_STEPS, true)) {
            throw new InvalidArgumentException("Invalid step: {$step}");
        }
    }

    public function getStepFields(string $step): array
    {
        $this->assertValidStep($step);
        return self::STEP_FIELDS[$step] ?? [];
    }

    public function getValidSteps(): array
    {
        return self::VALID_STEPS;
    }
}