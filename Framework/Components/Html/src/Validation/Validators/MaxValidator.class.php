<?php

declare(strict_types=1);

class MaxValidator extends AbstractLengthValidator
{
    public function validate(): array|string|bool
    {
        if ($this->isEmpty($this->inputValue)) {
            return false;
        }

        if ($this->length() > (int) $this->ruleValue) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'], $this->display),
                $this->errorParams['classes'],
            );
        }

        return false;
    }
}