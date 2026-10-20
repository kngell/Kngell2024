<?php

declare(strict_types=1);

class DateValidator extends AbstractValidator
{
    private const array SUPPORTED_FORMATS = [
        'Y-m-d' => 'YYYY-MM-DD',
        'd/m/Y' => 'DD/MM/YYYY',
        'm/d/Y' => 'MM/DD/YYYY',
        'd-m-Y' => 'DD-MM-YYYY',
        'Y-m-d H:i:s' => 'YYYY-MM-DD HH:MM:SS',
    ];

    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly mixed $ruleValue,
    ) {
    }

    public function validate(): array|string|bool
    {
        if ($this->isEmpty($this->inputValue)) {
            return false; // RequiredValidator handles empty values
        }

        $value = $this->trimString($this->inputValue);
        $config = $this->parseRuleValue();
        $format = $config['format'] ?? 'Y-m-d';

        $date = $this->parseDate($value, $format);
        if (!$date) {
            $formatDisplay = self::SUPPORTED_FORMATS[$format] ?? $format;
            return $this->errorMessage(
                sprintf(
                    $this->errorParams['messages']['format'] ?? 'The %s field must be in format %s',
                    $this->display,
                    $formatDisplay,
                ),
                $this->errorParams['classes'] ?? [],
            );
        }

        if (!$this->isDateInRange($date, $config)) {
            return $this->errorMessage(
                sprintf(
                    $this->errorParams['messages']['range'] ?? 'The %s field must be between %s and %s',
                    $this->display,
                    $config['min'] ?? 'no limit',
                    $config['max'] ?? 'no limit',
                ),
                $this->errorParams['classes'] ?? [],
            );
        }

        return false;
    }

    private function parseRuleValue(): array
    {
        if (is_string($this->ruleValue)) {
            return ['format' => $this->ruleValue];
        }

        return is_array($this->ruleValue) ? $this->ruleValue : [];
    }

    private function parseDate(string $dateString, string $format): ?DateTime
    {
        $date = DateTime::createFromFormat($format, $dateString);

        if (!$date || $date->format($format) !== $dateString) {
            return null;
        }

        return $date;
    }

    private function isDateInRange(DateTime $date, array $config): bool
    {
        if (isset($config['min']) && $date < new DateTime($config['min'])) {
            return false;
        }

        if (isset($config['max']) && $date > new DateTime($config['max'])) {
            return false;
        }

        return true;
    }
}