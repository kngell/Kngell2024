<?php

declare(strict_types=1);

/**
 * Validates a single item/object with nested rules
 * Triggered by: 'item' key in YAML
 * Data structure: { field: value, field2: value }
 * Rule structure: { rules: { field: { required: true } } }.
 */
class ItemValidator extends AbstractValidator
{
    private string $parentFieldPath;

    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly mixed $ruleValue,
        private ?AbstractValidatorCreator $validatorCreator,
        private string $fieldName,
    ) {
        $this->parentFieldPath = $fieldName;
    }

    public function setValidatorCreator(AbstractValidatorCreator $validatorCreator): void
    {
        $this->validatorCreator = $validatorCreator;
    }

    public function setParentFieldPath(string $parentFieldPath): void
    {
        $this->parentFieldPath = $parentFieldPath;
    }

    public function validate(): array|string|bool
    {
        if ($this->inputValue === null || $this->inputValue === '') {
            return false;
        }
        // Check if input is an array (object)
        if (!is_array($this->inputValue)) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'] ?? '%s must be an object', $this->display),
                $this->errorParams['classes'] ?? [],
            );
        }

        $rules = $this->ruleValue;

        // If just true, only validate it's an object
        if ($rules === true) {
            return false;
        }

        // Validate structure
        if (!is_array($rules) || !isset($rules['rules'])) {
            return $this->errorMessage(
                sprintf('Invalid configuration for %s: missing nested rules', $this->display),
                $this->errorParams['classes'] ?? [],
            );
        }

        $errors = [];

        // Validate each field in the object
        foreach ($rules['rules'] as $field => $fieldRules) {
            $fieldValue = $this->inputValue[$field] ?? null;
            $display = $fieldRules['display'] ?? $this->formatDisplayName($field);
            $currentFieldPath = "{$this->parentFieldPath}[{$field}]";

            // Handle nested items (single objects)
            if (isset($fieldRules['item']) && is_array($fieldRules['item'])) {
                $nestedValidator = new ItemValidator(
                    $this->errorParams,
                    $display,
                    $fieldValue,
                    $fieldRules['item'],
                    $this->validatorCreator,
                    $field,
                );
                $nestedValidator->setParentFieldPath($currentFieldPath);
                $nestedErrors = $nestedValidator->validate();
                if (!empty($nestedErrors)) {
                    $errors = array_merge($errors, $nestedErrors);
                }
            }
            // Handle nested arrays with items
            elseif (isset($fieldRules['array']) && $fieldRules['array'] === true && isset($fieldRules['items'])) {
                $nestedValidator = new ItemsValidator(
                    $this->errorParams,
                    $display,
                    $fieldValue,
                    $fieldRules['items'],
                    $this->validatorCreator,
                    $field,
                );
                $nestedValidator->setParentFieldPath($currentFieldPath);
                $nestedErrors = $nestedValidator->validate();
                if (!empty($nestedErrors)) {
                    $errors = array_merge($errors, $nestedErrors);
                }
            }
            // Validate individual field rules
            else {
                $fieldError = $this->validateFieldRules($fieldValue, $fieldRules, $display, $currentFieldPath);
                if ($fieldError !== false && $fieldError !== null) {
                    $errors[$currentFieldPath] = [$fieldError];
                }
            }
        }

        return empty($errors) ? false : $errors;
    }

    private function validateFieldRules(mixed $value, array $rules, string $display, string $fieldPath): string|bool
    {
        if ($this->validatorCreator === null) {
            return false;
        }

        foreach ($rules as $ruleName => $ruleValue) {
            // Skip structural keys
            if (in_array($ruleName, ['display', 'item', 'rules', 'array', 'items', 'custom_message'], true)) {
                continue;
            }

            try {
                $validator = $this->validatorCreator->create(
                    $ruleName,
                    $display,
                    $value,
                    $ruleValue,
                    $fieldPath,
                );

                if ($validator !== null) {
                    $error = $validator->validate();
                    if ($error !== false && $error !== null) {
                        return $error;
                    }
                }
            } catch (InvalidArgumentException $e) {
                // Skip unknown rules
                continue;
            }
        }

        return false;
    }

    private function formatDisplayName(string $fieldName): string
    {
        return ucwords(str_replace(['_', '-'], ' ', $fieldName));
    }
}