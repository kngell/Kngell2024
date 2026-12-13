<?php

declare(strict_types=1);

/**
 * Structural parser: splits a mixed condition array into operands, connectors,
 * parentheses and NOT, applies SQL boolean precedence (NOT > AND > XOR > OR) and
 * emits ONE condition unit per fluent call. Units themselves are opaque here:
 * they are interpreted only by ConditionNormalizer.
 *
 * Clause profiles tell the segmenter which fluent methods exist for a clause. Every
 * method named below must exist on the builder (SqlWhereConditionTrait,
 * SqlHavingTrait, SqlJoinTrait) and in SqlBuilderMethodRegistry.
 *
 * Usage (repository layer):
 *   applyMixedConditions($qb, $conditions);                              // WHERE
 *   applyMixedConditions($qb, $conditions, clause: 'having');            // HAVING
 *   applyMixedConditions($qb, $conditions, clause: 'on');                // JOIN ... ON
 *   applyMixedConditions($qb, $conditions, 'orWhere');                   // attach as `... OR (expr)`
 */
trait ConditionSegmenterTrait
{
    private const array CLAUSE_PROFILES = [
        'where' => [
            'first' => 'where',
            'scopes' => true,
            'connectors' => [
                'AND' => 'andWhere',
                'OR' => 'orWhere',
                'XOR' => 'xorWhere',
            ],
            'negated' => [
                'where' => 'whereNot',
                'andWhere' => 'andWhereNot',
                'orWhere' => 'orWhereNot',
                'xorWhere' => 'xorWhereNot',
            ],
        ],
        'having' => [
            'first' => 'having',
            'scopes' => true,
            'connectors' => [
                'AND' => 'andHaving',
                'OR' => 'orHaving',
                'XOR' => 'xorHaving',
            ],
            'negated' => [
                'having' => 'havingNot',
                'andHaving' => 'andHavingNot',
                'orHaving' => 'orHavingNot',
                'xorHaving' => 'xorHavingNot',
            ],
        ],
        'on' => [
            'first' => 'on',
            'scopes' => false, // no ON groups: a flat chain, folded by precedence in ConditionGroupBuilder
            'connectors' => [
                'AND' => 'andOn',
                'OR' => 'orOn',
                'XOR' => 'xorOn',
            ],
            'negated' => [
                'on' => 'onNot',
                'andOn' => 'andOnNot',
                'orOn' => 'orOnNot',
                'xorOn' => 'xorOnNot',
            ],
        ],
    ];

    /**
     * @param null|string $method entry method that attaches the whole expression to the builder;
     *                            defaults to the clause's first method (where / having / on)
     */
    protected function applyMixedConditions(
        SqlQueryBuilderInterface|SqlCommonConditionClauseInterface $qb,
        array $conditions,
        ?string $method = null,
        string $clause = 'where',
    ): void {
        $profile = $this->resolveProfile($clause);
        $method ??= $profile['first'];
        $this->assertMethodBelongsToProfile($method, $profile);

        $keys = array_keys($conditions);
        $pos = 0;
        $tokens = $this->normalizeTokens($this->tokenize($conditions, $keys, $pos, false));
        if ($tokens === []) {
            return;
        }

        // ON has no group support (no ON closures), but ConditionGroupBuilder folds a flat chain by
        // SQL precedence itself: mixed AND / OR / XOR are emitted in written order, explicit
        // parentheses are rejected.
        if (!$profile['scopes']) {
            if ($this->containsScope($tokens)) {
                throw new LogicException('ON conditions do not support parentheses (no ON groups yet).');
            }
            $this->emitFlatChain($qb, $tokens, $method, $profile);
            return;
        }

        $lowest = $this->lowestPrecedence($tokens);

        if ($lowest === null) { // single operand
            $this->emitOperand($qb, $tokens[0], $method, $profile);
            return;
        }

        // The expression's loosest connector binds looser than the connector attaching it to
        // the builder (e.g. `a OR b` attached with AND): without a group it would escape into
        // the surrounding predicates.
        if ($lowest < $this->methodPrecedence($method, $profile)) {
            $qb->$method(fn ($sub) => $this->emitNormalizedTokens($sub, $tokens, $profile['first'], $profile));
            return;
        }

        $this->emitNormalizedTokens($qb, $tokens, $method, $profile);
    }

    // ---------------------------------------------------------------
    // 1. Tokenizer: units (opaque blobs), scopes, connectors, NOT
    // ---------------------------------------------------------------
    private function tokenize(array $c, array $keys, int &$i, bool $inScope): array
    {
        $tokens = [];
        $n = count($keys);
        $negate = false;

        while ($i < $n) {
            $k = $keys[$i];
            $v = $c[$k];

            // Structural tokens only count at list positions: ['label' => '('] is data.
            if (is_int($k) && $v === ')') {
                $i++;
                if ($inScope) {
                    return $tokens;
                }
                continue; // stray ')': ignored, validation happens elsewhere
            }

            if (is_int($k) && $v === '(') {
                $i++;
                $tokens[] = $this->flagged(
                    ['type' => 'scope', 'tokens' => $this->tokenize($c, $keys, $i, true)],
                    $negate,
                );
                continue;
            }

            if (is_int($k) && is_array($v)) {
                $subKeys = array_keys($v);
                $p = 0;
                $tokens[] = $this->flagged(
                    ['type' => 'scope', 'tokens' => $this->tokenize($v, $subKeys, $p, false)],
                    $negate,
                );
                $i++;
                continue;
            }

            if (is_int($k) && is_string($v) && $this->isConnector($v)) {
                $tokens[] = ['type' => 'op', 'op' => strtoupper(trim($v))];
                $negate = false; // dangling NOT before a connector is dropped
                $i++;
                continue;
            }

            if (is_int($k) && is_string($v) && $this->isNegation($v)) {
                $negate = !$negate; // NOT NOT x === x
                $i++;
                continue;
            }

            $tokens[] = $this->flagged(['type' => 'unit', 'data' => $this->readUnit($c, $keys, $i)], $negate);
        }

        return $tokens;
    }

    /** Applies (and consumes) a pending NOT. */
    private function flagged(array $token, bool &$negate): array
    {
        if ($negate) {
            $token['not'] = true;
            $negate = false;
        }
        return $token;
    }

    private function readUnit(array $c, array $keys, int &$i): array
    {
        $k = $keys[$i];
        $v = $c[$k];

        if (is_string($k) || is_array($v) || $v instanceof Closure) {
            $i++;
            return [$k => $v];
        }

        $n = count($keys);
        $second = ($i + 1 < $n && is_int($keys[$i + 1])) ? $c[$keys[$i + 1]] : null;

        if ($second === null || $second === '(' || $second === ')'
            || (is_string($second) && ($this->isConnector($second) || $this->isNegation($second)))) {
            $take = 1; // lone element: the next token is a boundary, not a value
        } elseif (is_string($second) && ($op = $this->comparisonOperator($second)) !== null) {
            $take = $op->isPostfixUnary()
                ? 2
                : (($i + 2 < $n && is_int($keys[$i + 2])) ? 3 : 2); // value may be anything, even 'or'
        } else {
            $take = 2;
        }

        $unit = [];
        for ($j = 0; $j < $take; $j++, $i++) {
            $unit[] = $c[$keys[$i]];
        }
        return $unit;
    }

    // ---------------------------------------------------------------
    // 2. Normalization, precedence grouping + emission
    // ---------------------------------------------------------------

    /**
     * Drops empty scopes, unwraps one-operand scopes, inserts implicit AND between
     * adjacent operands and drops dangling connectors (leading, doubled, trailing).
     */
    private function normalizeTokens(array $tokens): array
    {
        $out = [];
        foreach ($tokens as $t) {
            if ($t['type'] === 'scope') {
                $t = $this->collapseScope($t);
                if ($t === null) {
                    continue;
                }
            }

            $prevIsOperand = $out !== [] && end($out)['type'] !== 'op';

            if ($t['type'] === 'op') {
                if ($prevIsOperand) {
                    $out[] = $t;
                }
                continue;
            }
            if ($prevIsOperand) {
                $out[] = ['type' => 'op', 'op' => 'AND'];
            }
            $out[] = $t;
        }
        if ($out !== [] && end($out)['type'] === 'op') {
            array_pop($out);
        }
        return $out;
    }

    private function collapseScope(array $scope): ?array
    {
        $inner = $this->normalizeTokens($scope['tokens']);
        if ($inner === []) {
            return null;
        }

        if (count($inner) === 1) {
            $child = $inner[0];
            $negated = (bool) ($scope['not'] ?? false) !== (bool) ($child['not'] ?? false);
            if ($negated) {
                $child['not'] = true;
            } else {
                unset($child['not']);
            }
            return $child;
        }

        $scope['tokens'] = $inner;
        return $scope;
    }

    /** Tokens must already be normalized (normalizeTokens is recursive over scopes). */
    private function emitNormalizedTokens(
        SqlQueryBuilderInterface|SqlCommonConditionClauseInterface $qb,
        array $tokens,
        string $first,
        array $profile,
    ): void {
        if ($tokens === []) {
            return;
        }

        $lowest = $this->lowestPrecedence($tokens);
        if ($lowest === null) { // single operand
            $this->emitOperand($qb, $tokens[0], $first, $profile);
            return;
        }

        // Split at every connector of the lowest precedence
        $runs = [[]];
        $ops = [];
        foreach ($tokens as $t) {
            if ($t['type'] === 'op' && SqlOperator::from($t['op'])->getPrecedence() === $lowest) {
                $ops[] = $t['op'];
                $runs[] = [];
            } else {
                $runs[array_key_last($runs)][] = $t;
            }
        }

        foreach ($runs as $idx => $run) {
            $method = $idx === 0 ? $first : $profile['connectors'][$ops[$idx - 1]];
            $this->emitRun($qb, $run, $method, $profile);
        }
    }

    private function emitRun(
        SqlQueryBuilderInterface|SqlCommonConditionClauseInterface $qb,
        array $run,
        string $method,
        array $profile,
    ): void {
        if (count($run) === 1) {
            $this->emitOperand($qb, $run[0], $method, $profile);
            return;
        }
        // Higher-precedence sub-expression: becomes its own group
        $qb->$method(fn ($sub) => $this->emitNormalizedTokens($sub, $run, $profile['first'], $profile));
    }

    private function emitOperand(
        SqlQueryBuilderInterface|SqlCommonConditionClauseInterface $qb,
        array $token,
        string $method,
        array $profile,
    ): void {
        if (($token['not'] ?? false) === true) {
            $method = $profile['negated'][$method]
                ?? throw new LogicException("No negated variant registered for '{$method}'.");
        }

        if ($token['type'] === 'scope') {
            $qb->$method(fn ($sub) => $this->emitNormalizedTokens($sub, $token['tokens'], $profile['first'], $profile));
            return;
        }
        $qb->$method($token['data']);
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------
    private function resolveProfile(string $clause): array
    {
        $key = strtolower(trim($clause));
        if (!isset(self::CLAUSE_PROFILES[$key])) {
            throw new InvalidArgumentException("Unsupported condition clause '{$clause}'.");
        }

        return self::CLAUSE_PROFILES[$key];
    }

    private function assertMethodBelongsToProfile(string $method, array $profile): void
    {
        $allowed = array_merge(
            [$profile['first']],
            array_values($profile['connectors']),
            array_values($profile['negated']),
        );
        if (!in_array($method, $allowed, true)) {
            throw new InvalidArgumentException("Method '{$method}' does not belong to this clause.");
        }
    }

    private function lowestPrecedence(array $tokens): ?int
    {
        $lowest = null;
        foreach ($tokens as $t) {
            if ($t['type'] === 'op') {
                $p = SqlOperator::from($t['op'])->getPrecedence();
                $lowest = $lowest === null ? $p : min($lowest, $p);
            }
        }
        return $lowest;
    }

    /**
     * Precedence of the connector a method attaches its condition with, read from the profile
     * (the registry link is ON for every ON method, so it cannot tell orOn from andOn).
     */
    private function methodPrecedence(string $method, array $profile): int
    {
        $connector = array_search($method, $profile['connectors'], true); // 'AND' | 'OR' | 'XOR' | false
        if ($connector === false) {
            foreach ($profile['negated'] as $baseMethod => $negatedMethod) {
                if ($negatedMethod === $method) {
                    $baseConnector = array_search($baseMethod, $profile['connectors'], true);
                    if ($baseConnector !== false) {
                        $connector = $baseConnector;
                    } elseif ($baseMethod === $profile['first']) {
                        $connector = 'AND';
                    }
                    break;
                }
            }
        }

        $operator = match ($connector) {
            'OR' => SqlOperator::OR,
            'XOR' => SqlOperator::XOR,
            default => SqlOperator::AND, // the clause's first method
        };

        return $operator->getPrecedence();
    }

    private function containsScope(array $tokens): bool
    {
        foreach ($tokens as $t) {
            if ($t['type'] === 'scope') {
                return true;
            }
        }
        return false;
    }

    /**
     * Operands and connectors in their written order, one fluent call each. The builder folds the
     * chain by SQL precedence (ConditionGroupBuilder), so no closure groups are needed.
     */
    private function emitFlatChain(
        SqlQueryBuilderInterface|SqlCommonConditionClauseInterface $qb,
        array $tokens,
        string $first,
        array $profile,
    ): void {
        $method = $first;
        foreach ($tokens as $t) {
            if ($t['type'] === 'op') {
                $method = $profile['connectors'][$t['op']];
                continue;
            }
            $this->emitOperand($qb, $t, $method, $profile);
        }
    }

    private function isConnector(string $value): bool
    {
        return in_array(strtoupper(trim($value)), ['AND', 'OR', 'XOR'], true);
    }

    private function isNegation(string $value): bool
    {
        return strtoupper(trim($value)) === 'NOT';
    }

    /** Same predicate as ConditionNormalizer, so both layers cut units identically. */
    private function comparisonOperator(string $value): ?SqlOperator
    {
        $op = SqlOperator::tryFrom(strtoupper(trim($value)));
        return $op?->isConditionOperator() ? $op : null;
    }
}