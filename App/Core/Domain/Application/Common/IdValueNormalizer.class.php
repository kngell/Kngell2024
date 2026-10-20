<?php

declare(strict_types=1);

use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

/**
 * Normalizes id-like values (int, numeric string, UUID, obfuscated token)
 * to a canonical int or UUID string.
 *
 * Two entry points:
 *   - normalize()       — for ids that may legitimately be UUIDs
 *                         (entities, users, categories, …)
 *   - normalizeToInt()  — for ids that are always positive ints
 *                         (movements, warehouse, …)
 *
 * Single source of truth for "what is an id" across the codebase.
 */
final class IdValueNormalizer
{
    public function __construct(
        private readonly ObfuscatorManager $obfuscator,
    ) {
    }

    /**
     * @return null|int|string  int for numeric ids, UUID string for UUIDs,
     *                          null when the value cannot be resolved.
     */
    public function normalize(mixed $value): null|string|int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            return $value;
        }

        if ($value instanceof UuidInterface) {
            return $value->toString();
        }

        if (!is_string($value)) {
            return null;
        }

        // Valid UUID string — leave as-is.
        if (Uuid::isValid($value)) {
            return $value;
        }

        // Numeric string — cast to int.
        if (is_numeric($value)) {
            return (int) $value;
        }

        // Obfuscated token — let the obfuscator resolve it.
        return $this->obfuscator->deobfuscate($value);
    }

    /**
     * Convenience wrapper for the common case: the id must be a positive int.
     * Returns null for UUIDs, non-numeric strings, zero, and negatives.
     */
    public function normalizeToInt(mixed $value): ?int
    {
        $normalized = $this->normalize($value);

        return is_int($normalized) && $normalized > 0 ? $normalized : null;
    }
}