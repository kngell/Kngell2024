<?php

declare(strict_types=1);

class RequiredIfValidator extends AbstractValidator
{
    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly string $ruleValue,
        private readonly array $formData,
        private readonly string $fieldName,
    ) {
    }

    public function validate(): array|string|bool
    {
        foreach ($this->parseConditions($this->ruleValue) as [$otherField, $expectedValue]) {
            $otherValue = $this->resolveFieldValue($otherField, $this->formData, $this->fieldName);

            $triggered = $expectedValue !== null
                ? $this->convertToString($otherValue) === $this->convertToString($expectedValue)
                : !$this->isEmpty($otherValue);

            if ($triggered && $this->isEmpty($this->inputValue)) {
                return $this->errorMessage(
                    sprintf($this->errorParams['message'], $this->display, $otherField),
                    $this->errorParams['classes'],
                );
            }
        }

        return false;
    }

    /**
     * Parse a rule value into a list of conditions.
     *
     * Grammar:
     *   condition := field | field=value
     *   rule      := condition ("|" condition)*
     *
     * @return array<int, array{0: string, 1: ?string}>
     */
    private function parseConditions(string $ruleValue): array
    {
        $conditions = [];

        foreach (explode('|', $ruleValue) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            if (str_contains($part, '=')) {
                [$field, $value] = explode('=', $part, 2);
                $conditions[] = [trim($field), trim($value)];
            } else {
                $conditions[] = [$part, null];
            }
        }

        return $conditions;
    }
}