<?php

declare(strict_types=1);

class EmailValidator extends AbstractValidator
{
    private const int MAX_EMAIL_LENGTH = 254; // RFC 5321 limit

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
            return false;
        }

        if (!is_string($this->inputValue)) {
            return $this->errorMessage(
                sprintf($this->errorParams['message'], $this->display),
                $this->errorParams['classes'],
            );
        }

        if (!$this->isValidEmailFormat($this->inputValue)) {
            return $this->errorMessage( // ✅ Fixed: was erroMessage
                sprintf($this->errorParams['message'], $this->display),
                $this->errorParams['classes'],
            );
        }

        return false;
    }

    private function isValidEmailFormat(string $email): bool
    {
        if (strlen($email) > self::MAX_EMAIL_LENGTH) {
            return false;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if (!$this->hasValidDomainPart($email)) {
            return false;
        }

        return true;
    }

    private function hasValidDomainPart(string $email): bool
    {
        $atPosition = strrpos($email, '@');
        if ($atPosition === false) {
            return false;
        }

        $domain = substr($email, $atPosition + 1);

        if (strpos($domain, '.') === false) {
            return false;
        }

        // Optional: DNS check (can be slow)
        if ($this->ruleValue === 'strict' || $this->ruleValue === true) {
            return $this->checkDnsRecord($domain);
        }

        return true;
    }

    private function checkDnsRecord(string $domain): bool
    {
        try {
            return checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A');
        } catch (Throwable) {
            return true;
        }
    }
}