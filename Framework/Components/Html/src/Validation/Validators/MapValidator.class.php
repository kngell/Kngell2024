<?php

declare(strict_types=1);

class MapValidator extends AbstractValidator
{
    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly mixed $ruleValue,
    ) {
    }

    public function validate(): array|string|bool
    {
        if (!is_array($this->inputValue) || array_is_list($this->inputValue)) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'], $this->display),
                $this->errorParams['classes'],
            );
        }

        foreach (array_keys($this->inputValue) as $key) {
            if (is_int($key) || (is_string($key) && ctype_digit($key))) {
                return $this->errorMessage(
                    sprintf($this->errorParams['message'], $this->display),
                    $this->errorParams['classes'],
                );
            }
        }

        return false;
    }
}