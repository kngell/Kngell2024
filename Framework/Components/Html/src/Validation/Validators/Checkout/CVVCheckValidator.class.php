<?php

declare(strict_types=1);
class CVVCheckValidator extends AbstractValidator
{
    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly mixed $ruleValue = null, // 3, 4, 'amex', 'auto', or 'disabled'
    ) {
    }

    public function validate(): array|string|bool
    {
        // If ruleValue is false, disabled, or 'disabled', skip
        if ($this->ruleValue === false || $this->ruleValue === 'disabled') {
            return false;
        }

        $cvv = (string) $this->inputValue;

        if (!ctype_digit($cvv)) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'] ?? 'CVV must contain only digits.', $this->display),
                $this->errorParams['classes'],
            );
        }

        // Determine expected length
        $expectedLength = null;

        if (is_numeric($this->ruleValue)) {
            $expectedLength = (int) $this->ruleValue;
        } elseif ($this->ruleValue === 'amex') {
            $expectedLength = 4;
        } elseif ($this->ruleValue === 'auto') {
            // Auto-detect from card brand - but we don't have access to other fields
            // In this pattern, we can't access other fields
            $expectedLength = 3; // Default
        } else {
            $expectedLength = 3; // Default
        }

        if (strlen($cvv) !== $expectedLength) {
            return $this->errorMessage(
                sprintf(
                    $this->errorParams['message'] ?? 'CVV must be %d digits.',
                    $this->display,
                    $expectedLength,
                ),
                $this->errorParams['classes'],
            );
        }

        return false;
    }
}