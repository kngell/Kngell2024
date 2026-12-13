<?php

declare(strict_types=1);

/**
 * Exhaustive SQL condition connectors.
 *
 * - Logical connectors (WHERE, HAVING, and 2nd+ conditions in JOIN ... ON):
 *   AND | OR | XOR | AND NOT | OR NOT | XOR NOT
 * - Initial JOIN connectors (1st condition in JOIN ... ON):
 *   ON | ON NOT
 */
enum SqlConditionLink: string
{
    /**
     * True for WHERE/HAVING and chained JOIN conditions (AND, OR, XOR and their NOT variants).
     */
    public function isLogical(): bool
    {
        return match ($this) {
            self::AND,
            self::OR,
            self::XOR,
            self::NOT,
            self::OR_NOT,
            self::XOR_NOT => true,
            self::ON,
            self::ON_NOT => false,
        };
    }

    /**
     * True for initial JOIN ... ON connectors.
     */
    public function isJoinConnective(): bool
    {
        return match ($this) {
            self::ON,
            self::ON_NOT => true,
            default => false,
        };
    }

    /**
     * True when the link carries a NOT modifier.
     */
    public function isNegated(): bool
    {
        return match ($this) {
            self::NOT,
            self::OR_NOT,
            self::XOR_NOT,
            self::ON_NOT => true,
            self::AND,
            self::OR,
            self::XOR,
            self::ON => false,
        };
    }

    /**
     * Strips negation:
     * NOT => AND, OR_NOT => OR, XOR_NOT => XOR, ON_NOT => ON.
     */
    public function base(): self
    {
        return match ($this) {
            self::NOT => self::AND,
            self::OR_NOT => self::OR,
            self::XOR_NOT => self::XOR,
            self::ON_NOT => self::ON,
            default => $this,
        };
    }

    /**
     * Applies negation to a positive link:
     * AND => NOT, OR => OR_NOT, XOR => XOR_NOT, ON => ON_NOT.
     */
    public function negated(): self
    {
        return match ($this) {
            self::AND => self::NOT,
            self::OR => self::OR_NOT,
            self::XOR => self::XOR_NOT,
            self::ON => self::ON_NOT,
            default => $this,
        };
    }

    /**
     * Converts a logical connector to an initial JOIN connector (used for the 1st condition in a JOIN):
     * AND => ON, NOT => ON_NOT, OR => ON, OR_NOT => ON_NOT, XOR => ON, XOR_NOT => ON_NOT.
     */
    public function asInitial(): self
    {
        return $this->isNegated() ? self::ON_NOT : self::ON;
    }

    /**
     * Converts an initial JOIN connector to a chained logical connector (used for 2nd+ conditions in a JOIN):
     * ON => AND, ON_NOT => NOT.
     */
    public function asChained(): self
    {
        return match ($this) {
            self::ON => self::AND,
            self::ON_NOT => self::NOT,
            default => $this,
        };
    }

    public function toSql(): string
    {
        return $this->value;
    }

    public static function getFrom(string $method): self
    {
        $mapping = SqlBuilderMethodRegistry::getMapping($method);

        return $mapping['link'] ?? self::AND;
    }
    // Standard logical connectors
    case AND = 'AND';
    case OR = 'OR';
    case XOR = 'XOR';

    // Negated logical connectors
    case NOT = 'AND NOT';
    case OR_NOT = 'OR NOT';
    case XOR_NOT = 'XOR NOT';

    // Initial JOIN ... ON connectors
    case ON = 'ON';
    case ON_NOT = 'ON NOT';
}
