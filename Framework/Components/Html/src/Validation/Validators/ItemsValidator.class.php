<?php

declare(strict_types=1);

/**
 * Validates an array of items/objects
 * Triggered by: 'items' key in YAML (requires array: true on parent)
 * Data structure: [{ field: value }, { field: value }]
 * Rule structure: { type: "object", rules: { field: { required: true } } }.
 */
class ItemsValidator extends AbstractValidator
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
        // Check if input is an array
        if (!is_array($this->inputValue)) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'] ?? '%s must be an array', $this->display),
                $this->errorParams['classes'] ?? [],
            );
        }

        $itemsRule = $this->ruleValue;

        // Validate structure
        if (!is_array($itemsRule) || ($itemsRule['type'] ?? null) !== 'object' || !isset($itemsRule['rules'])) {
            return $this->errorMessage(
                sprintf('Invalid configuration for %s: missing items type or rules', $this->display),
                $this->errorParams['classes'] ?? [],
            );
        }

        $errors = [];

        // Iterate through each item in the array
        foreach ($this->inputValue as $index => $item) {
            // Each item must be an array (object)
            if (!is_array($item)) {
                $fieldPath = "{$this->parentFieldPath}[{$index}]";
                $errors[$fieldPath] = [
                    $this->errorMessage(
                        sprintf('Item at position %d must be a valid object', $index + 1),
                        $this->errorParams['classes'] ?? [],
                    ),
                ];
                continue;
            }

            $itemValidator = new ItemValidator(
                $this->errorParams,
                $this->display . ' #' . ($index + 1),
                $item,
                $itemsRule,
                $this->validatorCreator,
                $this->fieldName,
            );
            $itemValidator->setParentFieldPath($this->parentFieldPath);

            $itemErrors = $itemValidator->validate();
            if (!empty($itemErrors)) {
                $errors = array_merge($errors, $itemErrors);
            }
        }

        return empty($errors) ? false : $errors;
    }
}