<?php

declare(strict_types=1);
class LuhnCheckValidator extends AbstractValidator
{
    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly mixed $ruleValue = null, // 'strict', 'basic', 'disabled', or 0-9
    ) {
    }

    public function validate(): array|string|bool
    {
        // If ruleValue is false, disabled, or 'disabled', skip
        if ($this->ruleValue === false || $this->ruleValue === 'disabled') {
            return false;
        }

        $cardNumber = preg_replace('/\s|-/', '', (string) $this->inputValue);

        if (!ctype_digit($cardNumber)) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'] ?? 'Invalid card number format.', $this->display),
                $this->errorParams['classes'],
            );
        }

        // If ruleValue is 'basic' or 'digits', only check digits
        if ($this->ruleValue === 'basic' || $this->ruleValue === 'digits') {
            return false;
        }

        // Luhn algorithm
        $sum = 0;
        $alternate = false;

        for ($i = strlen($cardNumber) - 1; $i >= 0; $i--) {
            $n = (int) $cardNumber[$i];

            if ($alternate) {
                $n *= 2;
                if ($n > 9) {
                    $n -= 9;
                }
            }

            $sum += $n;
            $alternate = !$alternate;
        }

        $modulo = $sum % 10;

        // If ruleValue is numeric, use it as expected modulo
        if (is_numeric($this->ruleValue)) {
            $expected = (int) $this->ruleValue;
            if ($modulo !== $expected) {
                return $this->errorMessage(
                    sprintf($this->errorParams['message'] ?? 'Invalid card number.', $this->display),
                    $this->errorParams['classes'],
                );
            }
            return false;
        }

        // Default: expect modulo = 0 (valid Luhn)
        if ($modulo !== 0) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'] ?? 'Invalid card number.', $this->display),
                $this->errorParams['classes'],
            );
        }

        return false;
    }
}