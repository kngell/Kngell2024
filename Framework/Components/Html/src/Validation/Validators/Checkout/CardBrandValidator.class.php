<?php

declare(strict_types=1);

class CardBrandValidator extends AbstractValidator
{
    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly mixed $ruleValue = null,
        private readonly array $inputFields = [],
    ) {
    }

    public function validate(): array|string|bool
    {
        // If ruleValue is false, disabled, or 'disabled', skip
        if ($this->ruleValue === false || $this->ruleValue === 'disabled') {
            return false;
        }

        $submittedBrand = (string) $this->inputValue;

        // Get card number from input fields
        $cardNumber = $this->resolveCardNumber();

        if ($cardNumber === null) {
            return $this->errorMessage(
                sprintf(
                    $this->errorParams['message'] ?? 'Unable to validate card brand.',
                    $this->display,
                ),
                $this->errorParams['classes'],
            );
        }

        $detectedBrand = $this->detectCardBrand($cardNumber);

        if ($detectedBrand === null) {
            // In 'loose' mode, don't fail if brand can't be detected
            if ($this->ruleValue === 'loose') {
                return false;
            }

            return $this->errorMessage(
                sprintf(
                    $this->errorParams['message'] ?? 'Unable to detect card type from number.',
                    $this->display,
                ),
                $this->errorParams['classes'],
            );
        }

        if ($detectedBrand !== $submittedBrand) {
            return $this->errorMessage(
                sprintf(
                    $this->errorParams['message'] ?? 'Card type mismatch. Expected %s, detected %s.',
                    $this->display,
                    $submittedBrand,
                    $detectedBrand,
                ),
                $this->errorParams['classes'],
            );
        }

        return false;
    }

    private function resolveCardNumber(): ?string
    {
        // Try different possible field names/paths
        $possiblePaths = [
            'card_number',
            'paymentDetails.cardNumber',
            'paymentDetails.card_number',
            'paymentDetails[cardNumber]',
            'paymentDetails[card_number]',
        ];

        foreach ($possiblePaths as $path) {
            $value = $this->getNestedValue($this->inputFields, $path);
            if ($value !== null && !empty($value)) {
                return (string) $value;
            }
        }

        return null;
    }

    private function getNestedValue(array $data, string $path): mixed
    {
        // Handle dot notation
        if (str_contains($path, '.')) {
            $parts = explode('.', $path);
            $current = $data;
            foreach ($parts as $part) {
                if (!isset($current[$part]) || !is_array($current[$part])) {
                    return null;
                }
                $current = $current[$part];
            }
            return $current;
        }

        // Handle bracket notation
        if (str_contains($path, '[')) {
            preg_match_all('/[^\[\]]+/', $path, $matches);
            $keys = $matches[0];
            $current = $data;
            foreach ($keys as $key) {
                if (!isset($current[$key]) || !is_array($current[$key])) {
                    return null;
                }
                $current = $current[$key];
            }
            return $current;
        }

        // Simple key
        return $data[$path] ?? null;
    }

    private function detectCardBrand(string $number): ?string
    {
        $cleaned = preg_replace('/\D/', '', $number);

        $patterns = [
            'visa' => '/^4/',
            'mastercard' => '/^(5[1-5]|2[2-7])/',
            'amex' => '/^3[47]/',
            'discover' => '/^(6011|65|64[4-9])/',
            'jcb' => '/^35/',
            'diners' => '/^(30[0-5]|36|38)/',
        ];

        foreach ($patterns as $brand => $pattern) {
            if (preg_match($pattern, $cleaned)) {
                return $brand;
            }
        }

        return null;
    }
}