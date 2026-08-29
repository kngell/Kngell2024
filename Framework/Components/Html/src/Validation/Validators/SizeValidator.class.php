<?php

declare(strict_types=1);

class SizeValidator extends AbstractValidator
{
    public function __construct(
        private readonly array $errorParams,
        private string $display,
        private mixed $inputValue,
        private mixed $ruleValue,
    ) {
    }

    public function validate(): array|string|bool
    {
        if ($this->isEmpty($this->inputValue)) {
            return false;
        }

        if (strlen((string) $this->inputValue) !== (int) $this->ruleValue) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'], $this->display, $this->ruleValue),
                $this->errorParams['classes'],
            );
        }
        return false;
    }
}