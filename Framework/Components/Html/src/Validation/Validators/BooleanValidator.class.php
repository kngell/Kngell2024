<?php

declare(strict_types=1);

class BooleanValidator extends AbstractValidator
{
    public function __construct(
        private readonly array $errorParams,
        private string $display,
        private mixed $inputValue,
    ) {
    }

    public function validate(): array|string|bool
    {
        if ($this->isEmpty($this->inputValue)) {
            return false;
        }

        $validBooleans = [true, false, 1, 0, '1', '0', 'true', 'false', 'on', 'off'];
        if (!in_array($this->inputValue, $validBooleans, true)) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'], $this->display),
                $this->errorParams['classes'],
            );
        }
        return false;
    }
}