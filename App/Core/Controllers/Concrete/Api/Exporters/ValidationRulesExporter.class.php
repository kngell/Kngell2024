<?php

declare(strict_types=1);

final class ValidationRulesExporter implements ConfigExporterInterface
{
    private const array CLIENT_ALLOWED_RULES = [
        'required', 'min', 'max', 'pattern', 'numeric',
        'min_value', 'max_value', 'required_if', 'required_checked', 'lte', 'gte', 'list', 'map',
        'array', 'max_items', 'min_items',
        'mimes', 'file_size', 'upload_limit', 'post_limit', 'max_files',
        'integer', 'decimal', 'boolean', 'email', 'url',
        'date_format', 'future_date', 'date_after_or_equal', 'date_after',
        'time_format', 'datetime_format',
    ];

    private const array SERVER_ONLY_RULES = [
        'unique', 'exists', 'file', 'image', 'custom_callback', 'back_dating',
    ];

    public function __construct(
        private readonly FormValidationRuleProcessor $ruleProcessor,
        private readonly ValidationMessageService $messageService,
    ) {
    }

    /**
     * @param string $rulesFileName e.g. "stockEventRules"
     */
    public function exportForClient(string $rulesFileName, array $options = []): array
    {
        $normalized = $this->ruleProcessor->process($rulesFileName);

        return [
            'rules' => $this->filterClientRules($normalized),
            'settings' => $this->buildSettings(),
            'client_allowed_rules' => self::CLIENT_ALLOWED_RULES,
            'server_only_rules' => self::SERVER_ONLY_RULES,
            'source_file' => $rulesFileName . '.yaml',
        ];
    }

    public function getGlobalSettings(): array
    {
        return $this->buildSettings();
    }

    /**
     * @param string $rulesFileName e.g. "stockEventRules"
     */
    public function clearRulesCache(string $rulesFileName): bool
    {
        return $this->ruleProcessor->clearRulesCache($rulesFileName);
    }

    public function clearCache(string $source): bool
    {
        return $this->ruleProcessor->clearRulesCache($source);
    }

    public function clearAllCache(): bool
    {
        return $this->ruleProcessor->clearAllCache();
    }

    private function buildSettings(): array
    {
        return [
            'defaultMessage' => $this->messageService->getAllMessages(),
            'classes' => [
                'hint' => $this->messageService->getHintClasses(),
                'error' => $this->messageService->getErrorClasses(),
            ],
        ];
    }

    // ─── Filtering ────────────────────────────────────────────────────────

    private function filterClientRules(array $rules): array
    {
        $clientRules = [];

        foreach ($rules as $field => $fieldRules) {
            if (!is_array($fieldRules)) {
                continue;
            }

            $filtered = isset($fieldRules['items']) && is_array($fieldRules['items'])
                ? $this->filterNestedStructure($fieldRules)
                : $this->filterFlatFieldRules($fieldRules);

            if (!empty($filtered)) {
                $clientRules[$field] = $filtered;
            }
        }

        return $clientRules;
    }

    private function filterFlatFieldRules(array $fieldRules): array
    {
        $filtered = [];

        foreach ($fieldRules as $rule => $value) {
            if (in_array($rule, self::SERVER_ONLY_RULES, true)) {
                continue;
            }

            if (in_array($rule, self::CLIENT_ALLOWED_RULES, true)) {
                // Already normalized — copy as-is.
                $filtered[$rule] = $value;
                continue;
            }

            // Structural keys that must survive.
            if (in_array($rule, ['display', 'type', 'when'], true)) {
                $filtered[$rule] = $value;
            }
        }

        return $filtered;
    }

    private function filterNestedStructure(array $structure): array
    {
        $filtered = [];

        $allowedStructureRules = ['array', 'max_items', 'min_items'];

        foreach ($structure as $key => $value) {
            if (in_array($key, $allowedStructureRules, true)) {
                $filtered[$key] = $value;   // already normalized
                continue;
            }

            if ($key === 'items' && is_array($value)) {
                $filtered[$key] = $this->filterNestedItems($value);
                continue;
            }

            if (in_array($key, ['type', 'display', 'when'], true)) {
                $filtered[$key] = $value;
            }
        }

        return $filtered;
    }

    private function filterNestedItems(array $items): array
    {
        $filtered = [];

        foreach ($items as $key => $value) {
            if ($key === 'type') {
                $filtered[$key] = $value;
            } elseif ($key === 'rules' && is_array($value)) {
                $filtered[$key] = $this->filterClientRules($value);
            } else {
                $filtered[$key] = $value;
            }
        }

        return $filtered;
    }
}