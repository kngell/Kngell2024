<?php

declare(strict_types=1);
class ExpiryFutureCheckValidator extends AbstractValidator
{
    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly mixed $ruleValue = null, // 0, 1, 2 (years offset), or 'disabled'
    ) {
    }

    public function validate(): array|string|bool
    {
        // If ruleValue is false, disabled, or 'disabled', skip
        if ($this->ruleValue === false || $this->ruleValue === 'disabled') {
            return false;
        }

        $expiry = (string) $this->inputValue;

        if (!preg_match('/^(0[1-9]|1[0-2])\s?\/\s?([0-9]{2})$/', $expiry, $matches)) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'] ?? 'Invalid expiry date format. Use MM/YY.', $this->display),
                $this->errorParams['classes'],
            );
        }

        $month = (int) $matches[1];
        $year = (int) $matches[2] + 2000;

        if ($month < 1 || $month > 12) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'] ?? 'Invalid expiry month.', $this->display),
                $this->errorParams['classes'],
            );
        }

        $currentYear = (int) date('Y');
        $currentMonth = (int) date('m');

        // Get minimum year offset from ruleValue
        $minYearOffset = is_numeric($this->ruleValue) ? (int) $this->ruleValue : 0;
        $minYear = $currentYear + $minYearOffset;

        // Check if expiry is before minimum year
        if ($year < $minYear) {
            return $this->errorMessage(
                sprintf(
                    $this->errorParams['message'] ?? 'Card expiry must be at least %d years from now.',
                    $this->display,
                    $minYearOffset,
                ),
                $this->errorParams['classes'],
            );
        }

        // Check if expiry is in the past
        if ($year < $currentYear || ($year === $currentYear && $month < $currentMonth)) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'] ?? 'Card has expired.', $this->display),
                $this->errorParams['classes'],
            );
        }

        return false;
    }
}