<?php

declare(strict_types=1);

class FutureDateValidator extends AbstractValidator
{
    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly string $ruleValue,
    ) {
    }

    public function validate(): array|string|bool
    {
        if ($this->isEmpty($this->inputValue)) {
            return false;
        }
        if (empty($this->errorParams['message'])) {
            return false; // no error path
        }

        $value = $this->trimString($this->inputValue);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return false; // DateFormatValidator owns format errors
        }

        $today = new DateTimeImmutable('today');
        $isFuture = $date > $today;
        $mode = $this->ruleValue ?: 'not_allowed';

        $shouldError =
            ($mode === 'not_allowed' && $isFuture) ||
            ($mode === 'required' && !$isFuture);

        if ($shouldError) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'], $this->display),
                $this->errorParams['classes'] ?? [],
            );
        }
        return false;
    }
}