<?php

declare(strict_types=1);

class DateFormatValidator extends AbstractValidator
{
    /** PHP date-format token → regex fragment. Extend as needed. */
    private const array TOKEN_REGEX = [
        'Y' => '\d{4}',
        'y' => '\d{2}',
        'm' => '(?:0[1-9]|1[0-2])',
        'n' => '(?:[1-9]|1[0-2])',
        'd' => '(?:0[1-9]|[12]\d|3[01])',
        'j' => '(?:[1-9]|[12]\d|3[01])',
        'H' => '(?:[01]\d|2[0-3])',
        'i' => '[0-5]\d',
        's' => '[0-5]\d',
    ];

    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly mixed $ruleValue = true,
    ) {
    }

    public function validate(): array|string|bool
    {
        if ($this->isEmpty($this->inputValue)) {
            return false; // RequiredValidator owns emptiness
        }

        $value = $this->trimString($this->inputValue);
        $format = $this->resolveFormat();

        $regex = $this->buildRegex($format);
        if ($regex === null || !preg_match($regex, $value)) {
            return $this->fail();
        }

        // Calendar sanity check — only meaningful when we can round-trip
        // through DateTimeImmutable (Y-m-d / Y-m-d H:i:s etc).
        $probeFormat = $format === 'Y-m-d' ? '!Y-m-d' : '!' . $format;
        $date = DateTimeImmutable::createFromFormat($probeFormat, $value);
        if ($date === false || $date->format($format) !== $value) {
            return $this->fail();
        }

        return false;
    }

    private function resolveFormat(): string
    {
        // true / 1 / "1" → default
        if ($this->ruleValue === true || $this->ruleValue === 1 || $this->ruleValue === '1') {
            return 'Y-m-d';
        }
        // String format spec
        if (is_string($this->ruleValue) && $this->ruleValue !== '') {
            return $this->ruleValue;
        }
        // Anything else (false, null, 0, ...) → treat as "no format enforced";
        // use the ISO default so we still validate shape.
        return 'Y-m-d';
    }

    private function buildRegex(string $format): ?string
    {
        $source = '';
        $escapeNext = false;

        foreach (str_split($format) as $ch) {
            if ($escapeNext) {
                $source .= preg_quote($ch, '/');
                $escapeNext = false;
                continue;
            }
            if ($ch === '\\') {
                $escapeNext = true;
                continue;
            }
            if (isset(self::TOKEN_REGEX[$ch])) {
                $source .= self::TOKEN_REGEX[$ch];
                continue;
            }
            // Literal char
            $source .= preg_quote($ch, '/');
        }

        return '/^' . $source . '$/';
    }

    private function fail(): string
    {
        return $this->errorMessage(
            sprintf($this->errorParams['message'], $this->display),
            $this->errorParams['classes'] ?? [],
        );
    }
}