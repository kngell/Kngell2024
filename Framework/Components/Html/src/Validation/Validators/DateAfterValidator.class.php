<?php

declare(strict_types=1);

class DateAfterValidator extends AbstractValidator
{
    /**
     * Formats accepted when parsing either side of the comparison.
     * Extend if your app supports more.
     */
    private const array SUPPORTED_FORMATS = [
        'Y-m-d H:i:s',
        'Y-m-d',
        'd/m/Y',
        'm/d/Y',
        'd-m-Y',
    ];

    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly string $ruleValue,   // name of the field to compare against
        private readonly array $formData,
        private readonly string $fieldName,
        private readonly bool $orEqual = false,   // ← new
    ) {
    }

    public function validate(): array|string|bool
    {
        if ($this->isEmpty($this->inputValue)) {
            return false; // RequiredValidator owns emptiness
        }

        $otherDateValue = $this->resolveFieldValue(
            $this->ruleValue,
            $this->formData,
            $this->fieldName,
        );

        // If the referenced field is empty/missing, defer to its own Required rule.
        if ($this->isEmpty($otherDateValue)) {
            return false;
        }

        $currentDate = $this->tryParse($this->trimString($this->inputValue));
        $otherDate = $this->tryParse($this->trimString($otherDateValue));

        // If either side isn't parseable, defer to DateFormatValidator.
        if ($currentDate === null || $otherDate === null) {
            return false;
        }

        $isSatisfied = $this->orEqual
            ? $currentDate >= $otherDate
            : $currentDate > $otherDate;

        if (!$isSatisfied) {
            // ✅ Fix: use singular `message` key, which is what
            // resolveRuleMessage() actually produces.
            $template = $this->errorParams['message'] ?? '%s must be after %s';
            return $this->errorMessage(
                sprintf($template, $this->display, $this->ruleValue),
                $this->errorParams['classes'] ?? [],
            );
        }

        return false;
    }

    private function tryParse(string $value): ?DateTimeImmutable
    {
        foreach (self::SUPPORTED_FORMATS as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            if ($date !== false && $date->format($format) === $value) {
                return $date;
            }
        }
        return null;
    }
}