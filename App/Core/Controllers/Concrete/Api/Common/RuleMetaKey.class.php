<?php

declare(strict_types=1);

/**
 * Metadata keys a rule descriptor may carry.
 *
 * A rule value in YAML is either:
 *   - scalar form:  `array: true`
 *   - object form:  `array: { ruleValue: true, custom_message: "..." }`
 *
 * ValidationMessageService::resolveRuleMessage() normalizes both into a
 * single wrapper shape:
 *
 *   { "ruleValue": <the actual value>, "message": "<resolved message>" }
 *
 * This wrapper is what the exporter emits and what the JS client consumes.
 * `ruleValue` is the value handed to the validator; `message` is the
 * fully resolved string (rule-level override, or the global default).
 *
 * Other keys in this enum (severity, groups, ...) are optional metadata
 * that can ride along inside either the raw YAML object or the resolved
 * wrapper. They are inert for validation but available to any layer that
 * cares to read them.
 */
enum RuleMetaKey: string
{
    case RULE_VALUE = 'ruleValue';
    case MESSAGE = 'message';
    case SEVERITY = 'severity';
    case GROUPS = 'groups';
    case CUSTOM_MESSAGE = 'custom_message';
}