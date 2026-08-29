<?php

declare(strict_types=1);

class AcceptedValidator extends AbstractValidator
{
    public function __construct(
        private readonly array $errorParams,
        private string $display,
        private mixed $inputValue,
    ) {
    }

    public function validate(): array|string|bool
    {
        $acceptedValues = [true, 1, '1', 'true', 'on', 'yes'];
        if (!in_array($this->inputValue, $acceptedValues, true)) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'], $this->display),
                $this->errorParams['classes'],
            );
        }
        return false;
    }
}