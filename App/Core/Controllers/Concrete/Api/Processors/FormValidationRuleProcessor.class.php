<?php

declare(strict_types=1);

final class FormValidationRuleProcessor extends AbstractCachedSource
{
    private const array STRUCTURAL_KEYS = ['display', 'type', 'when'];

    protected string $configType = 'validation_rules';

    public function __construct(
        private readonly CacheManager $cacheManager,
        private readonly RulesFileLoaderInterface $rulesLoader,
        private readonly ValidationMessageService $messageService,
    ) {
        parent::__construct($cacheManager->createCache('formRules'));
    }

    /**
     * @throws ValidationException when the rules file cannot be loaded.
     *
     * @return array<string, array<string, mixed>>
     */
    public function process(string $rulesFileName): array
    {
        $cached = $this->getCachedOrGenerate(
            $rulesFileName,
            fn (): array => $this->loadAndNormalize($rulesFileName),
        );

        return $cached['rules'];
    }

    public function clearRulesCache(string $rulesFileName): bool
    {
        return $this->clearCache($rulesFileName);
    }

    public function clearAllCache(): bool
    {
        return $this->cache->clear();
    }

    /**
     * @return array{ path: string, rules: array }
     */
    private function loadAndNormalize(string $rulesFileName): array
    {
        $resolved = $this->rulesLoader->load($rulesFileName);

        return [
            'path' => $resolved['path'],
            'rules' => $this->normalize($resolved['data']),
        ];
    }

    // ─── Normalization (unchanged) ────────────────────────────────────────

    private function normalize(array $rules): array
    {
        $out = [];

        foreach ($rules as $fieldName => $fieldRules) {
            $out[$fieldName] = is_array($fieldRules)
                ? $this->normalizeFieldRules($fieldRules)
                : $fieldRules;
        }

        return $out;
    }

    private function normalizeFieldRules(array $fieldRules): array
    {
        $out = [];

        foreach ($fieldRules as $key => $value) {
            if (in_array($key, self::STRUCTURAL_KEYS, true)) {
                $out[$key] = $value;
                continue;
            }

            if ($key === 'items' && is_array($value)) {
                $out[$key] = $this->normalizeNestedItems($value);
                continue;
            }

            $out[$key] = $this->messageService->resolveRuleMessage($key, $value);
        }

        return $out;
    }

    private function normalizeNestedItems(array $items): array
    {
        if (!isset($items['rules']) || !is_array($items['rules'])) {
            return $items;
        }

        return [
            ...$items,
            'rules' => $this->normalize($items['rules']),
        ];
    }
}