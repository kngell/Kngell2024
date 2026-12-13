<?php

declare(strict_types=1);

final class StockEventValidatorCreator extends AbstractValidatorCreator
{
    public function __construct(
        private ?Model $model,
        private array $inputFields,
        private ValidationConfig $config,
    ) {
    }

    public function create(
        string $ruleName,
        string $display,
        mixed $inputValue,
        mixed $ruleValue,
        string $fieldName,
        ?string $customMessage = null,
    ): ?AbstractValidator {
        $errorParams = [
            'message' => $this->config->getMessage($ruleName),
            'classes' => $this->config->getHintClasses(),
        ];

        if ($customMessage !== null) {
            $errorParams['message'] = $customMessage;
        }

        if ($this->hasCustomRule($ruleName)) {
            return new CustomRuleValidator($ruleName, $display, $inputValue, $ruleValue, $this);
        }

        if ($this->isSimpleRule($ruleName)) {
            return new SimpleRuleValidator($errorParams, $display, $inputValue, $ruleName, $ruleValue);
        }

        return match ($ruleName) {
            // Core
            'required' => new RequiredValidator($errorParams, $display, $inputValue),
            'required_if' => new RequiredIfValidator($errorParams, $display, $inputValue, $ruleValue, $this->inputFields, $fieldName),
            'string' => new StringValidator($errorParams, $display, $inputValue),
            'numeric' => new NumericValidator($errorParams, $display, $inputValue, $ruleValue),
            'boolean' => new BooleanValidator($errorParams, $display, $inputValue),
            'in' => new InValidator($errorParams, $display, $inputValue, $ruleValue),
            'min' => new MinValidator($errorParams, $display, $inputValue, $ruleValue),
            'max' => new MaxValidator($errorParams, $display, $inputValue, $ruleValue),
            'min_value' => new MinValueValidator($errorParams, $display, $inputValue, $ruleValue),
            'max_value' => new MaxValueValidator($errorParams, $display, $inputValue, $ruleValue),
            'min_length' => new MinLengthValidator($errorParams, $display, $inputValue, $ruleValue),
            'max_length' => new MaxLengthValidator($errorParams, $display, $inputValue, $ruleValue),
            'pattern' => new PatternValidator($errorParams, $display, $inputValue, $ruleValue),
            // Dates
            'date_format' => new DateFormatValidator($errorParams, $display, $inputValue, $ruleValue),
            'future_date' => new FutureDateValidator($errorParams, $display, $inputValue, (string) $ruleValue),
            'back_dating' => new BackDatingValidator(
                $errorParams,
                $display,
                $inputValue,
                $ruleValue,
                $this->model,
                $this->inputFields,
                $fieldName,
            ),
            'date_after' => new DateAfterValidator($errorParams, $display, $inputValue, (string) $ruleValue, $this->inputFields, $fieldName, false),
            'date_after_or_equal' => new DateAfterValidator($errorParams, $display, $inputValue, (string) $ruleValue, $this->inputFields, $fieldName, true),

            // Structural (for movements array)
            'array' => new ArrayValidator($errorParams, $display, $inputValue, $ruleValue),
            'item' => new ItemValidator($errorParams, $display, $inputValue, $ruleValue, $this, $fieldName),
            'items' => new ItemsValidator($errorParams, $display, $inputValue, $ruleValue, $this, $fieldName),
            'max_items' => new MaxItemsValidator($errorParams, $display, $inputValue, $ruleValue),
            'min_items' => new MinItemsValidator($errorParams, $display, $inputValue, $ruleValue),
            'list' => new ListValidator($errorParams, $display, $inputValue, $ruleValue),
            'map' => new MapValidator($errorParams, $display, $inputValue, $ruleValue),

            default => null,
        };
    }
}