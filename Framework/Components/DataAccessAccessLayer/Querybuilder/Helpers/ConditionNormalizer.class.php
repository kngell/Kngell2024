<?php

declare(strict_types=1);

class ConditionNormalizer
{
    /** @var list<SqlOperator>|null */
    private ?array $rawOperators = null;

    /**
     * @return list<array> empty for an empty unit, otherwise exactly one node
     */
    public function normalize(array $unit): array
    {
        // Fluent methods receive units through a variadic (having($unit) stores [$unit]).
        // A lone array element is that wrapper: a unit never starts with an array, because
        // its first element is a field name, a raw string or a closure.
        if (count($unit) === 1 && array_is_list($unit) && is_array($unit[0])) {
            return $this->normalize($unit[0]);
        }

        if ($unit === []) {
            return [];
        }

        return [$this->parseUnit($unit)];
    }

    private function parseUnit(array $unit): array
    {
        // Associative pair: exactly one entry.
        if (array_filter(array_keys($unit), 'is_string') !== []) {
            if (count($unit) !== 1) {
                throw new InvalidArgumentException(sprintf(
                    'ConditionNormalizer expects ONE condition per call, got %d entries. '
                    . 'Conditions must be segmented before they reach the query builder.',
                    count($unit),
                ));
            }
            $field = array_key_first($unit);

            return $this->associativeNode((string) $field, $unit[$field]);
        }

        $parts = array_values($unit);
        $count = count($parts);

        if ($parts[0] instanceof Closure) {
            if ($count !== 1) {
                throw new InvalidArgumentException('A closure condition cannot be combined with other parts.');
            }
            return ['type' => 'closure', 'closure' => $parts[0]];
        }

        if (!is_string($parts[0])) {
            throw new InvalidArgumentException(
                sprintf('A condition must start with a field name, got %s.', get_debug_type($parts[0])),
            );
        }

        return match ($count) {
            1 => $this->parseRawCondition($parts[0])
                ?? throw new InvalidArgumentException("Cannot interpret '{$parts[0]}' as a condition."),
            2 => $this->pairNode($parts[0], $parts[1]),
            3 => $this->tripleNode($parts[0], $parts[1], $parts[2]),
            default => throw new InvalidArgumentException(
                sprintf('A condition has at most 3 parts (field, operator, value), got %d.', $count),
            ),
        };
    }

    private function associativeNode(string $field, mixed $value): array
    {
        // Only IS NULL / IS TRUE / ... may be written as the value. Words like
        // 'and', 'all', 'range' are data and stay data.
        if (is_string($value)) {
            $op = $this->findConditionOperator($value);
            if ($op !== null && $op->isPostfixUnary()) {
                return $this->conditionNode($field, $op->value, null);
            }
        }

        return $this->conditionNode($field, SqlOperator::EQUALS->value, $value);
    }

    /** [field, X]: X is a postfix operator (IS NULL) or the value of an equality. */
    private function pairNode(string $field, mixed $second): array
    {
        // ['EXISTS', $subquery] / ['NOT EXISTS', $subquery]: prefix operator, no left-hand column.
        if ($second instanceof SqlQuery) {
            $keyword = strtoupper((string) preg_replace('/\s+/', ' ', trim($field)));
            if ($keyword === 'EXISTS' || $keyword === 'NOT EXISTS') {
                return ['type' => 'exists', 'operator' => $keyword, 'right' => $second];
            }
        }

        if (is_string($second)) {
            $op = $this->findConditionOperator($second);
            if ($op !== null) {
                if ($op->isPostfixUnary()) {
                    return $this->conditionNode($field, $op->value, null);
                }
                throw new InvalidArgumentException("Operator '{$op->value}' on '{$field}' requires a value.");
            }
        }

        return $this->conditionNode($field, SqlOperator::EQUALS->value, $second);
    }

    /** [field, op, value] */
    private function tripleNode(string $field, mixed $operator, mixed $value): array
    {
        $op = is_string($operator) ? $this->findConditionOperator($operator) : null;
        if ($op === null) {
            throw new InvalidArgumentException(sprintf(
                "Unknown operator %s on '%s'.",
                is_string($operator) ? "'{$operator}'" : get_debug_type($operator),
                $field,
            ));
        }
        if ($op->isPostfixUnary()) {
            throw new InvalidArgumentException("Operator '{$op->value}' on '{$field}' takes no value.");
        }

        return $this->conditionNode($field, $op->value, $value);
    }

    /**
     * Parse "icon IS NOT NULL", "age >= 18", "id IN (1, 2)", "age BETWEEN 1 AND 5".
     * Returns null when the string contains no recognisable operator.
     */
    private function parseRawCondition(string $condition): ?array
    {
        if (!preg_match('/^\s*(\S+)\s+(.+?)\s*$/s', $condition, $m)) {
            return null;
        }
        [, $field, $rest] = $m;

        foreach ($this->operatorsLongestFirst() as $op) {
            $pattern = '/^' . str_replace(' ', '\s+', preg_quote($op->value, '/')) . '(?:\s+(.*))?$/is';
            if (!preg_match($pattern, $rest, $om)) {
                continue;
            }

            $operand = trim($om[1] ?? '');

            if ($op->isPostfixUnary()) {
                if ($operand !== '') {
                    throw new InvalidArgumentException("Unexpected '{$operand}' after '{$op->value}' in \"{$condition}\".");
                }
                return $this->conditionNode($field, $op->value, null);
            }

            if ($operand === '') {
                throw new InvalidArgumentException("Operator '{$op->value}' requires a value in \"{$condition}\".");
            }

            return $this->conditionNode($field, $op->value, $this->parseOperand($op, $operand, $condition));
        }

        return null;
    }

    private function parseOperand(SqlOperator $op, string $operand, string $original): mixed
    {
        if ($op->isListOperator()) {
            if (!preg_match('/^\((.*)\)$/s', $operand, $m)) {
                throw new InvalidArgumentException("Expected a parenthesised list after '{$op->value}' in \"{$original}\".");
            }
            if (trim($m[1]) === '') {
                return [];
            }
            return array_map(
                fn (?string $item): string => $this->unquote((string) $item),
                str_getcsv($m[1], ',', "'", ''),
            );
        }

        if ($op->isRangeOperator()) {
            $parts = preg_split('/\s+AND\s+/i', $operand);
            if ($parts === false || count($parts) !== 2) {
                throw new InvalidArgumentException("Expected 'x AND y' after '{$op->value}' in \"{$original}\".");
            }
            return [$this->unquote($parts[0]), $this->unquote($parts[1])];
        }

        return $this->unquote($operand);
    }

    /**
     * Syntax only: removes one pair of matching surrounding quotes from a raw-string
     * operand. No type inference: "10", "null", "01234" all stay strings and the
     * type normalizer decides what they are when the parameter is created.
     */
    private function unquote(string $value): string
    {
        $value = trim($value);

        if (preg_match('/^([\'"])(.*)\1$/s', $value, $m)) {
            return $m[2];
        }

        return $value;
    }

    private function conditionNode(string $left, string $operator, mixed $right): array
    {
        return ['type' => 'condition', 'left' => $left, 'operator' => $operator, 'right' => $right];
    }

    /**
     * Operators that may appear between a field and a value. Logical, arithmetic,
     * prefix (ALL/ANY/EXISTS/DISTINCT) and SQL keyword cases (ON, RANGE, END...)
     * are deliberately excluded so ordinary words are never mistaken for operators.
     */
    private function findConditionOperator(string $value): ?SqlOperator
    {
        $normalized = strtoupper((string) preg_replace('/\s+/', ' ', trim($value)));
        $op = SqlOperator::tryFrom($normalized);

        return $op !== null && $op->isConditionOperator() ? $op : null;
    }

    /**
     * @return list<SqlOperator>
     */
    private function operatorsLongestFirst(): array
    {
        if ($this->rawOperators === null) {
            $ops = array_values(array_filter(
                SqlOperator::cases(),
                static fn (SqlOperator $op): bool => $op->isConditionOperator(),
            ));
            usort($ops, static fn (SqlOperator $a, SqlOperator $b): int => strlen($b->value) <=> strlen($a->value));
            $this->rawOperators = $ops;
        }

        return $this->rawOperators;
    }
}