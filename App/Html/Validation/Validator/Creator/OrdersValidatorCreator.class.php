<?php

declare(strict_types=1);

final class OrdersValidatorCreator extends AbstractValidatorCreator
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

        // Check for custom rules first
        if ($this->hasCustomRule($ruleName)) {
            return new CustomRuleValidator($ruleName, $display, $inputValue, $ruleValue, $this);
        }

        // Check for simple rules
        if ($this->isSimpleRule($ruleName)) {
            return new SimpleRuleValidator($errorParams, $display, $inputValue, $ruleName, $ruleValue);
        }

        return match ($ruleName) {
            'required' => new RequiredValidator($errorParams, $display, $inputValue),
            'min' => new MinValidator($errorParams, $display, $inputValue, $ruleValue),
            'max' => new MaxValidator($errorParams, $display, $inputValue, $ruleValue),
            'string' => new StringValidator($errorParams, $display, $inputValue),
            'numeric' => new NumericValidator($errorParams, $display, $inputValue, $ruleValue),
            'boolean' => new BooleanValidator($errorParams, $display, $inputValue),
            'in' => new InValidator($errorParams, $display, $inputValue, $ruleValue),
            'required_if' => new RequiredIfValidator(
                $errorParams,
                $display,
                $inputValue,
                $ruleValue,
                $this->inputFields,
                $fieldName,
            ),
            'email' => new EmailValidator($errorParams, $display, $inputValue, $ruleValue),
            'pattern' => new PatternValidator($errorParams, $display, $inputValue, $ruleValue),
            'min_length' => new MinLengthValidator($errorParams, $display, $inputValue, $ruleValue),
            'max_length' => new MaxLengthValidator($errorParams, $display, $inputValue, $ruleValue),
            'min_value' => new MinValueValidator($errorParams, $display, $inputValue, $ruleValue),
            'max_value' => new MaxValueValidator($errorParams, $display, $inputValue, $ruleValue),

            // Payment validators

            default => null,
        };
    }
}