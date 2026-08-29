<?php

declare(strict_types=1);

class PatternValidator extends AbstractValidator
{
    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly string $ruleValue, // regex pattern
    ) {
    }

    public function validate(): array|string|bool
    {
        if ($this->inputValue === null || $this->inputValue === '') {
            return false;
        }

        // Use a delimiter unlikely to appear in hand-authored patterns,
        // or preg_quote if the pattern is ever built dynamically
        $result = @preg_match('#' . $this->ruleValue . '#u', (string) $this->inputValue);

        if ($result === false) {
            // This is a config/programmer error, not a user input error —
            // don't show it as a field validation message
            throw new RuntimeException(
                sprintf('Invalid regex pattern for field "%s": %s', $this->display, $this->ruleValue),
            );
        }

        if ($result === 0) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'], $this->display),
                $this->errorParams['classes'],
            );
        }

        return false;
    }
}