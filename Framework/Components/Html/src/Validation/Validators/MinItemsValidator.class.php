<?php

declare(strict_types=1);

class MinItemsValidator extends AbstractValidator
{
    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly mixed $ruleValue, // int: minimum number of items
    ) {
    }

    public function validate(): array|string|bool
    {
        if ($this->isEmpty($this->inputValue)) {
            return false; // Let RequiredValidator / ArrayValidator handle emptiness
        }

        if (!is_array($this->inputValue) && !$this->inputValue instanceof Countable) {
            // Not a collection — this is ArrayValidator's job to report, not ours.
            return false;
        }

        $min = (int) $this->ruleValue;

        if ($min < 0) {
            // Misconfiguration; fail loudly rather than silently pass.
            throw new InvalidArgumentException(
                sprintf('min_items rule must be >= 0, got %d for field "%s"', $min, $this->display),
            );
        }

        $count = is_array($this->inputValue)
            ? count($this->inputValue)
            : count($this->inputValue); // Countable

        if ($count < $min) {
            return $this->errorMessage(
                sprintf(
                    $this->errorParams['messages']['min_items']
                        ?? 'The %s field must contain at least %d item(s)',
                    $this->display,
                    $min,
                ),
                $this->errorParams['classes'] ?? [],
            );
        }

        return false;
    }
}