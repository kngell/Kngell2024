<?php

declare(strict_types=1);

/**
 * Typed view over a canonical rule wrapper.
 *
 * The processor emits rule values as plain arrays of the form
 * `{ ruleValue: mixed, message: string, ...optional metadata }`. This DTO
 * gives callers a typed read of the shape, without changing the wire
 * representation (arrays remain the canonical storage).
 *
 * Used at the read site — e.g. when the server Validator extracts the
 * scalar `ruleValue` and resolved `message` before dispatching to a
 * specific validator.
 */
final class RuleMetaConfig
{
    public function __construct(
        public readonly mixed $ruleValue,
        public readonly string $message,
        public readonly ?string $severity = null,
        public readonly array $groups = [],
    ) {
    }

    /**
     * Build from a canonical wrapper array.
     *
     * @param array  $wrapper         e.g. { ruleValue: true, message: "..." }
     * @param string $fallbackMessage used when the wrapper has no `message`
     *                                key. In the current pipeline every rule
     *                                value carries one; this parameter exists
     *                                for defensive use by callers that may
     *                                receive a partial wrapper.
     */
    public static function fromArray(array $wrapper, string $fallbackMessage = ''): self
    {
        return new self(
            ruleValue: $wrapper[RuleMetaKey::RULE_VALUE->value] ?? null,
            message: (string) ($wrapper[RuleMetaKey::MESSAGE->value] ?? $fallbackMessage),
            severity: $wrapper[RuleMetaKey::SEVERITY->value] ?? null,
            groups: (array) ($wrapper[RuleMetaKey::GROUPS->value] ?? []),
        );
    }
}