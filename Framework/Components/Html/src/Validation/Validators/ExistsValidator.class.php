<?php

declare(strict_types=1);
final class ExistsValidator extends AbstractValidator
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
        if ($this->inputValue === null || $this->inputValue === '') {
            return false; // required rule's job
        }

        $found = $this->addresses->belongsToUser(
            (int) $this->inputValue,
            $this->currentUserId,
        );

        if (!$found) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'], $this->display),
                $this->errorParams['classes'],
            );
        }

        return false;
    }
}