<?php

declare(strict_types=1);

abstract class AbstractLengthValidator extends AbstractValidator
{
    public function __construct(
        protected readonly array $errorParams,
        protected readonly string $display,
        protected readonly mixed $inputValue,
        protected readonly mixed $ruleValue,
    ) {
    }

    protected function length(): int
    {
        $value = is_scalar($this->inputValue) ? (string) $this->inputValue : '';
        return mb_strlen($value);
    }
}