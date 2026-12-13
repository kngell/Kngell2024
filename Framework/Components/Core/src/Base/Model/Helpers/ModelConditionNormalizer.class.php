<?php

declare(strict_types=1);

/**
 * Normalizes a raw $params bag into conditions + modifiers.
 *
 * Responsibilities (one job, shared by read and write paths):
 *   - Split $params into conditions and modifiers.
 *   - Detect explicit conditions (a 'conditions' key) vs implicit.
 *   - Preserve condition shape (assoc, numeric, raw strings, nested groups).
 *   - Deobfuscate string values in place, preserving shape.
 *
 * Does NOT interpret modifiers — the caller decides what 'limit', 'page',
 * 'order_by' etc. mean. Returns them raw.
 *
 * Used by:
 *   - ModelQueryPayload (read path)
 *   - ModelOperationPayload (write path)
 *
 * This is the single source of truth for "what is a modifier?" — the
 * MODIFIER_KEYS constant lives here and nowhere else.
 */
final class ModelConditionNormalizer
{
    private const array MODIFIER_KEYS = [
        'ORDER_BY', 'ORDER', 'ORDER BY', 'SORT',
        'LIMIT', 'OFFSET',
        'PAGE', 'PERPAGE', 'PER_PAGE', 'PER PAGE',
        'DELETE_OPTION', 'DELETEOPTION',
        'SOFT_DELETE', 'SOFTDELETE',
        'WITH', 'EAGER',
        'SELECT', 'COLUMNS',
        'ARCHIVED_AT', 'ARCHIVEDAT',
        'KEYFIELD', 'KEY_FIELD',
    ];

    public function __construct(private Entity $prototype)
    {
    }

    /**
     * @return array{
     *     conditions: array,
     *     modifiers: array<string, mixed>,
     *     hasExplicitConditions: bool
     * }
     */
    public function normalize(array $params): array
    {
        $explicit = $this->extractExplicitConditions($params);

        $conditions = $explicit ?? [];
        foreach ($params as $key => $value) {
            if ($key === 'conditions') {
                continue;
            }
            if (is_string($key) && $this->isModifier($key)) {
                continue;
            }
            if (is_int($key)) {
                $conditions[] = $value;
            } else {
                $conditions[$key] = $value;
            }
        }

        return [
            'conditions' => $this->deobfuscateConditions($conditions),
            'modifiers' => $this->extractModifiers($params),
            'hasExplicitConditions' => $explicit !== null,
        ];
    }

    public function isModifier(string $key): bool
    {
        if (!in_array(strtoupper($key), self::MODIFIER_KEYS, true)) {
            return false;
        }
        return !$this->prototypeHasField($key);
    }

    public function extractDeleteOption(array $modifiers): ?string
    {
        foreach ($modifiers as $key => $value) {
            if (in_array(strtoupper((string) $key), ['DELETE_OPTION', 'DELETEOPTION', 'SOFT_DELETE', 'SOFTDELETE'], true)) {
                return (string) $value;
            }
        }
        return null;
    }

    public function extractArchivedAt(array $modifiers): ?DateTimeImmutable
    {
        foreach ($modifiers as $key => $value) {
            if (!in_array(strtoupper((string) $key), ['ARCHIVED_AT', 'ARCHIVEDAT'], true)) {
                continue;
            }
            if ($value instanceof DateTimeImmutable) {
                return $value;
            }
            if (!is_string($value) || $value === '') {
                continue;
            }
            try {
                return new DateTimeImmutable($value);
            } catch (Exception) {
                return null;
            }
        }
        return null;
    }

    private function prototypeHasField(string $key): bool
    {
        return $this->prototype->hasProperty($key);
    }

    /**
     * @return null|array Returns null if no explicit conditions key exists.
     *                    Throws if the key exists but isn't an array.
     */
    private function extractExplicitConditions(array $params): ?array
    {
        if (!array_key_exists('conditions', $params)) {
            return null;
        }
        if (!is_array($params['conditions'])) {
            throw new InvalidArgumentException(sprintf(
                'The "conditions" key must be an array, %s given.',
                get_debug_type($params['conditions']),
            ));
        }
        return $params['conditions'];
    }

    /**
     * @return array<string, mixed> Raw modifier values, unnormalized.
     */
    private function extractModifiers(array $params): array
    {
        $modifiers = [];
        foreach ($params as $key => $value) {
            if (is_string($key) && $this->isModifier($key)) {
                $modifiers[$key] = $value;
            }
        }
        return $modifiers;
    }

    // ─── Deobfuscation (shape-preserving) ──────────────────────

    private function deobfuscateConditions(array $conditions): array
    {
        if ($conditions !== []
            && array_is_list($conditions)
            && count($conditions) % 2 === 0
        ) {
            return $this->deobfuscateKeyValuePairs($conditions);
        }

        $out = [];
        foreach ($conditions as $key => $value) {
            if (is_array($value)) {
                $out[$key] = $this->deobfuscateConditions($value);
                continue;
            }
            if (is_string($value) && ObfuscationUtils::isObfuscated($value)) {
                $out[$key] = is_string($key)
                    ? $this->deobfuscateValue($value, $key)
                    : $this->deobfuscateAny($value);
                continue;
            }
            $out[$key] = $value;
        }
        return $out;
    }

    private function deobfuscateKeyValuePairs(array $list): array
    {
        $out = [];
        $count = count($list);
        for ($i = 0; $i < $count; $i += 2) {
            $field = $list[$i];
            $value = $list[$i + 1] ?? null;

            $isFieldName = is_string($field)
                && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $field) === 1;

            if ($isFieldName
                && is_string($value)
                && ObfuscationUtils::isObfuscated($value)
            ) {
                $out[$i] = $field;
                $out[$i + 1] = $this->deobfuscateValue($value, $field);
            } else {
                $out[$i] = $field;
                $out[$i + 1] = $value;
            }
        }
        return $out;
    }

    private function deobfuscateValue(string $value, string $fieldName): mixed
    {
        try {
            if ($this->isKeyField($fieldName)) {
                return $this->deobfuscateIfNeeded($value);
            }
            return $this->deobfuscateForeignValue($value, $fieldName);
        } catch (Throwable) {
            return $value;
        }
    }

    private function deobfuscateAny(string $value): mixed
    {
        try {
            if ($this->prototype->getEntityKeyField()) {
                return $this->deobfuscateIfNeeded($value);
            }
        } catch (Throwable) {
        }
        return $value;
    }

    private function deobfuscateIfNeeded(mixed $value): mixed
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }
        if (!$this->isObfuscationEnabled()) {
            return $value;
        }
        if (!ObfuscationUtils::isObfuscated($value)) {
            return $value;
        }

        $keyProperty = $this->prototype->getEntityKeyProperty();
        if ($keyProperty === false || $keyProperty === null) {
            return $value;
        }
        $property = $this->prototype->getProperty($keyProperty);
        $normalizer = $this->prototype->getNormalizer();

        return $normalizer->normalizeFromClientToEntity($value, $property, $this->prototype);
    }

    private function deobfuscateForeignValue(string $value, ?string $fieldName = null): mixed
    {
        if ($fieldName === null) {
            return $this->deobfuscateAny($value);
        }

        $property = $this->prototype->getProperty($fieldName);
        $normalizer = $this->prototype->getNormalizer();

        $rawId = $normalizer->normalizeFromClientToEntity($value, $property, $this->prototype);

        if ($rawId === null) {
            return $value;
        }

        return is_numeric($rawId) ? (int) $rawId : $rawId;
    }

    private function isKeyField(string $fieldName): bool
    {
        return $fieldName === $this->prototype->getEntityKeyField();
    }

    private function isObfuscationEnabled(): bool
    {
        $format = $this->prototype->getFormat();
        return $format?->obfuscate === true;
    }
}