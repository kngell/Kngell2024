<?php

declare(strict_types=1);

final class ValidationMessageService
{
    public function __construct(
        private readonly array $validationConfig,
        private readonly ?SessionInterface $session = null,
    ) {
        if (empty($this->validationConfig)) {
            throw new InvalidArgumentException('Validation configuration is empty');
        }
    }

    public function getMessage(string $rule): string
    {
        $locale = $this->getCurrentLocale();
        $messages = $this->validationConfig['messages'] ?? $this->getDefaultMessages();
        $message = $messages[$rule] ?? $messages['default'] ?? '%s is invalid.';
        if (is_array($message)) {
            $message = $message['default'] ?? '%s is invalid.';
        }
        return $this->localizeMessage((string) $message, $locale, $rule);
    }

    public function getHintClasses(): array
    {
        return $this->validationConfig['classes']['hint'] ?? ['input-box__hint-text', 'invalid-feedback'];
    }

    public function getErrorClasses(): array
    {
        return $this->validationConfig['classes']['error'] ?? ['error-message', 'text-danger'];
    }

    public function formatMessage(string $rule, array $params): string
    {
        $message = $this->getMessage($rule);
        foreach ($params as $key => $value) {
            if (is_int($key)) {
                $message = preg_replace('/%[sdf]/', (string) $value, $message, 1);
            } else {
                $message = str_replace("{{$key}}", (string) $value, $message);
            }
        }
        return $message;
    }

    public function getAllMessages(): array
    {
        return $this->validationConfig['messages'] ?? $this->getDefaultMessages();
    }

    /**
     * @return array{ruleValue: mixed, message: string}
     */
    public function resolveRuleMessage(string $ruleName, mixed $ruleValue): array
    {
        $ruleValueKey = RuleMetaKey::RULE_VALUE->value;
        $messageKey = RuleMetaKey::MESSAGE->value;
        $customKey = RuleMetaKey::CUSTOM_MESSAGE->value;

        // Scalar input → wrap with resolved message.
        if (!is_array($ruleValue) || !array_key_exists($ruleValueKey, $ruleValue)) {
            return [
                $ruleValueKey => $ruleValue,
                $messageKey => $this->getRuleMessage($ruleName, $this->deriveMode($ruleName, $ruleValue)),
            ];
        }

        // Object input → unwrap and resolve.
        $resolved = [$ruleValueKey => $ruleValue[$ruleValueKey]];
        $override = $ruleValue[$customKey] ?? null;
        $innerValue = $ruleValue[$ruleValueKey];

        $resolved[$messageKey] = is_string($override) && $override !== ''
            ? $override
            : $this->getRuleMessage($ruleName, $this->deriveMode($ruleName, $innerValue));

        foreach (RuleMetaKey::cases() as $metaKey) {
            if (
                $metaKey === RuleMetaKey::RULE_VALUE
                || $metaKey === RuleMetaKey::CUSTOM_MESSAGE
                || $metaKey === RuleMetaKey::MESSAGE
            ) {
                continue;
            }
            if (array_key_exists($metaKey->value, $ruleValue)) {
                $resolved[$metaKey->value] = $ruleValue[$metaKey->value];
            }
        }
        return $resolved;
    }

    public function getConfig(): array
    {
        return $this->validationConfig;
    }

    private function getRuleMessage(string $rule, ?string $mode = null): string
    {
        $locale = $this->getCurrentLocale();
        $messages = $this->validationConfig['messages'] ?? $this->getDefaultMessages();
        $entry = $messages[$rule] ?? null;
        $compositeKey = $mode !== null ? "{$rule}.{$mode}" : $rule;

        if (is_string($entry)) {
            return $this->localizeMessage($entry, $locale, $compositeKey);
        }
        if (is_array($entry)) {
            if ($mode !== null && isset($entry[$mode]) && is_string($entry[$mode])) {
                return $this->localizeMessage($entry[$mode], $locale, $compositeKey);
            }
            if (isset($entry['default']) && is_string($entry['default'])) {
                return $this->localizeMessage($entry['default'], $locale, "{$rule}.default");
            }
        }
        return $this->localizeMessage('%s is invalid.', $locale, 'default');
    }

    private function deriveMode(string $ruleName, mixed $value): ?string
    {
        if ($ruleName === 'back_dating' && is_int($value) && $value === 0) {
            return 'zero';
        }
        if ($ruleName === 'future_date' && is_string($value)) {
            return $value;
        }
        return null;
    }

    private function getCurrentLocale(): string
    {
        if ($this->session !== null && $this->session->exists('locale')) {
            $locale = $this->session->get('locale');
            return is_string($locale) ? $locale : 'en';
        }
        return 'en';
    }

    private function getDefaultMessages(): array
    {
        return [
            'required' => '%s is required.',
            'min' => '%s must be at least %s characters.',
            'max' => '%s must be at most %s characters.',
            'pattern' => '%s format is invalid.',
            'numeric' => '%s must be a number.',
            'min_value' => '%s must be at least %s.',
            'max_value' => '%s must be at most %s.',
            'lte' => '%s must be less than or equal to %s.',
            'gte' => '%s must be greater than or equal to %s.',
            'required_if' => '%s is required when %s is present.',
            'password_match' => 'Passwords do not match.',
            'email' => '%s must be a valid email address.',
            'url' => '%s must be a valid URL.',
            'date_format' => '%s must be a valid date.',
            'future_date' => [
                'not_allowed' => '%s cannot be in the future.',
                'required' => '%s must be in the future.',
                'default' => '%s has an invalid future-date policy.',
            ],
            'back_dating' => [
                'default' => '%s cannot be more than %s days in the past.',
                'zero' => '%s cannot be in the past.',
            ],
            'boolean' => '%s must be true or false.',
            'default' => '%s is invalid.',
        ];
    }

    private function localizeMessage(string $message, string $locale, ?string $key = null): string
    {
        $translations = [
            'fr' => [
                'required' => '%s est requis.',
                'min' => '%s doit avoir au moins %s caractères.',
                'max' => '%s doit avoir au maximum %s caractères.',
                'pattern' => '%s a un format invalide.',
                'date_format' => '%s doit être une date valide.',
                'future_date.not_allowed' => '%s ne peut pas être dans le futur.',
                'future_date.required' => '%s doit être dans le futur.',
                'future_date.default' => '%s a une politique de date future invalide.',
                'back_dating.default' => '%s ne peut pas remonter à plus de %s jours.',
                'back_dating.zero' => '%s ne peut pas être dans le passé.',
                'date_after' => '%s doit être après %s.',
                'date_after_or_equal' => '%s doit être égal ou après %s.',
                'default' => '%s est invalide.',
            ],
            'es' => [
                'required' => '%s es requerido.',
                'min' => '%s debe tener al menos %s caracteres.',
                'max' => '%s debe tener como máximo %s caracteres.',
                'pattern' => '%s tiene un formato inválido.',
                'date_format' => '%s debe ser una fecha válida.',
                'future_date.not_allowed' => '%s no puede estar en el futuro.',
                'future_date.required' => '%s debe estar en el futuro.',
                'future_date.default' => '%s tiene una política de fecha futura inválida.',
                'back_dating.default' => '%s no puede retroceder más de %s días.',
                'back_dating.zero' => '%s no puede estar en el pasado.',
                'date_after' => '%s debe ser después de %s.',
                'date_after_or_equal' => '%s debe ser igual o después de %s.',
                'default' => '%s es inválido.',
            ],
        ];

        // 1. Prefer composite/rule key.
        if ($key !== null && isset($translations[$locale][$key])) {
            return $translations[$locale][$key];
        }
        // 2. Fall back to English (the message was already resolved in English).
        return $message;
    }
}