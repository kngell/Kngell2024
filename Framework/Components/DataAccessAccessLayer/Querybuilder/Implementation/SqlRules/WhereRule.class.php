<?php

declare(strict_types=1);

class WhereRule extends AbstractRules
{
    public function __construct(
        private mixed $conditions,
        EntityManagerInterface $em,
        string $method,
        QueryState $state,
        private ConditionNormalizer $conditionNormalizer,
        ?string $customAlias = null,
    ) {
        parent::__construct($em, $method, $customAlias, $state);
    }

    public function getRule(array $conditions): string
    {
        $nodes = $this->normalize($conditions);
        if ($nodes === []) {
            return '';
        }

        $tableHelper = $this->createTableHelper($this->extractKeyColumns($conditions));

        $baseMethod = $this->method;
        try {
            return $this->renderNodes($nodes, $tableHelper);
        } finally {
            $this->method = $baseMethod;
        }
    }

    public function getConditions(): mixed
    {
        return $this->conditions;
    }

    /**
     * Typed nodes from the normalizer, with null / list semantics resolved:
     *   x = null   => x IS NULL        x <> null => x IS NOT NULL
     *   x IN 5     => x IN (5)
     */
    protected function normalize(array $conditions): array
    {
        return $this->finalizeNodes($this->conditionNormalizer->normalize($conditions));
    }

    protected function buildColumnReference(mixed $rightCondition, TablesAliasHelper $tableHelper): string
    {
        if (!is_string($rightCondition)) {
            throw new BadQueryArgumentException(
                sprintf('Expected a column reference, got %s.', get_debug_type($rightCondition)),
            );
        }

        [$table, $column] = $tableHelper->mapTableColumn($rightCondition, 1);

        // The column is concatenated into SQL: it must be a plain identifier (or a parsed expression).
        if (!ColumnTypeDetector::isComplexExpression($column)
            && !preg_match('/^[A-Za-z_][A-Za-z0-9_$]*$/', $column)) {
            throw new BadQueryArgumentException("Invalid column reference '{$column}'.");
        }

        $tableAlias = $this->state->tableAlias;
        $aliasCheck = $this->state->aliasCheck;

        [$table, $alias] = $tableHelper->get($table, $tableAlias, $aliasCheck);

        $this->state->tableAlias = $tableAlias;
        $this->state->aliasCheck = $aliasCheck;

        return !empty($alias) ? $alias . '.' . $column : $column;
    }

    protected function buildRightSide(array $condition, TablesAliasHelper $tableHelper): string
    {
        $rawValue = $condition['right'];

        if ($rawValue instanceof SqlQuery) {
            $this->prepareSubQueryState($rawValue);
            $rawString = $rawValue->build();
            $this->mergeSubQueryState($rawValue);

            return '(' . $rawString . ')';
        }

        if ($this->isWhereOrHavingMethod()) {
            return $this->buildParameterValue($condition, $tableHelper);
        }

        return $this->buildColumnReference($rawValue, $tableHelper);
    }

    /**
     * A condition is an IN condition when its operator is IN / NOT IN, or when a plain
     * equality was given an array. (No more substring matching on 'in'.).
     */
    protected function isInCondition(array $condition): bool
    {
        $operator = SqlOperator::tryFrom((string) ($condition['operator'] ?? ''));

        if ($operator !== null && $operator->isListOperator()) {
            return true;
        }

        return $operator === SqlOperator::EQUALS && is_array($condition['right'] ?? null);
    }

    protected function isOnValueCondition(): bool
    {
        return in_array($this->method, ['onValue', 'orOnValue'], true);
    }

    protected function isWhereOrHavingMethod(): bool
    {
        $whereMethods = SqlBuilderMethodRegistry::getMethodsForClause(SqlClause::WHERE);
        $havingMethods = SqlBuilderMethodRegistry::getMethodsForClause(SqlClause::HAVING);

        return in_array($this->method, array_merge($whereMethods, $havingMethods), true);
    }

    // ------------------------------------------------------------------
    // Node handling
    // ------------------------------------------------------------------

    private function finalizeNodes(array $nodes): array
    {
        return array_map(function (array $node): array {
            if ($node['type'] !== 'condition') {
                return $node;
            }

            $operator = SqlOperator::tryFrom($node['operator'])
                ?? throw new InvalidArgumentException("Unknown operator '{$node['operator']}'.");
            $right = $node['right'];

            if ($right === null) {
                if ($operator === SqlOperator::EQUALS) {
                    $node['operator'] = SqlOperator::IS_NULL->value;
                } elseif ($operator === SqlOperator::NOT_EQUALS || $operator === SqlOperator::NOT_EQUALS_ALT) {
                    $node['operator'] = SqlOperator::IS_NOT_NULL->value;
                } elseif (!$operator->isPostfixUnary()) {
                    throw new InvalidArgumentException(
                        "Operator '{$operator->value}' on '{$node['left']}' cannot be used with null.",
                    );
                }
            } elseif ($operator->isListOperator() && !is_array($right) && !$right instanceof SqlQuery) {
                $node['right'] = [$right];
            }

            return $node;
        }, $nodes);
    }

    /**
     * The segmenter hands over exactly one condition per call, so there is nothing
     * to connect here: AND / OR / XOR are chosen upstream through the method name.
     */
    private function renderNodes(array $nodes, TablesAliasHelper $tableHelper): string
    {
        $baseMethod = $this->method;
        $parts = [];

        foreach ($nodes as $index => $node) {
            // Every condition starts from the caller's method, so an IN / onValue
            // switch can never leak into a later condition.
            $this->method = $baseMethod;

            $part = match ($node['type']) {
                'closure' => $this->renderClosure($node['closure']),
                'exists' => $this->renderExists($node),
                'condition' => $this->renderCondition($node, $tableHelper),
                default => throw new InvalidArgumentException("Unknown node type '{$node['type']}'."),
            };

            $parts[] = $this->getConditionLink($index) . $part;
        }

        $this->method = $baseMethod;

        return trim(implode('', $parts));
    }

    /** EXISTS (subquery) / NOT EXISTS (subquery): a prefix operator, so there is no left-hand column. */
    private function renderExists(array $node): string
    {
        $subquery = $node['right'];

        $this->prepareSubQueryState($subquery);
        $sql = $subquery->build();
        $this->mergeSubQueryState($subquery);

        return SqlOperator::from($node['operator'])->toSql() . ' (' . $sql . ')';
    }

    private function renderClosure(Closure $closure): string
    {
        $closureRule = new ClosureConditionRule(
            $this->em,
            $this->tables,
            $this->method,
            $this->state,
            $closure,
        );

        return $closureRule->getRule([$closure]);
    }

    private function renderCondition(array $condition, TablesAliasHelper $tableHelper): string
    {
        // whereBetween('age', [18, 30]) arrives as `=` + array: use the method's own range
        // operator instead of letting the IN conversion below turn it into `age IN (18, 30)`.
        if ($condition['operator'] === SqlOperator::EQUALS->value && is_array($condition['right'])) {
            $default = SqlBuilderMethodRegistry::getDefaultOperator((string) $this->method);
            if ($default !== null && $default->isRangeOperator()) {
                $condition['operator'] = $default->value;
            }
        }

        if ($this->isInCondition($condition)) {
            $condition = $this->prepareInCondition($condition);

            // `IN ()` is invalid SQL: an empty list matches nothing, `NOT IN ()` matches everything.
            if ($condition['right'] === []) {
                return SqlOperator::from($condition['operator']) === SqlOperator::NOT_IN ? '1 = 1' : '1 = 0';
            }
        }

        if ($this->isOnValueCondition()) {
            $this->method = 'where';
        }

        return $this->buildCondition($condition, $tableHelper);
    }

    private function prepareInCondition(array $condition): array
    {
        if (!$this->isInMethod()) {
            $this->method = 'whereIn';
        }

        // Plain `=` with an array: take the operator mapped to the current method (IN / NOT IN).
        // Methods such as whereNot / orOn / xorHaving map to NOT / OR / XOR, which are connectors
        // and not list operators: fall back to IN (negation, if any, is carried by the link).
        if ($condition['operator'] === SqlOperator::EQUALS->value) {
            $mapped = SqlOperator::tryFrom((string) $this->getOperation($condition));
            $condition['operator'] = ($mapped !== null && $mapped->isListOperator())
                ? $mapped->value
                : SqlOperator::IN->value;
        }

        return $condition;
    }

    // ------------------------------------------------------------------
    // SQL building
    // ------------------------------------------------------------------

    private function buildCondition(array $condition, TablesAliasHelper $tableHelper): string
    {
        $operator = SqlOperator::from($condition['operator']);
        $leftSide = $this->buildLeftSide($condition['left'], $tableHelper);
        $sqlOperator = $operator->toSql(); // strips internal suffixes such as _JSON / _ARR / _SPAT

        // IS NULL, IS NOT TRUE, ... : no right-hand side at all
        if ($operator->isPostfixUnary()) {
            return $leftSide . ' ' . $sqlOperator;
        }

        // BETWEEN :a AND :b
        if ($operator->isRangeOperator()) {
            $range = $condition['right'];
            if (!is_array($range) || count($range) !== 2) {
                throw new BadQueryArgumentException("'{$operator->value}' on '{$condition['left']}' needs exactly two values.");
            }
            [$from, $to] = array_values($range);

            return $leftSide . ' ' . $sqlOperator . ' '
                . $this->buildSingleParameter($from, $condition, $tableHelper)
                . ' AND '
                . $this->buildSingleParameter($to, $condition, $tableHelper);
        }

        return $leftSide . ' ' . $sqlOperator . ' ' . $this->buildRightSide($condition, $tableHelper);
    }

    private function buildLeftSide(string $left, TablesAliasHelper $tableHelper): string
    {
        $tableAlias = $this->state->tableAlias;
        $aliasCheck = $this->state->aliasCheck;
        $alias = $this->customAlias;

        [$table, $column] = $tableHelper->mapTableColumn($left);
        if ($alias === null) {
            [$table, $alias] = $tableHelper->get($table, $tableAlias, $aliasCheck);

            // Persist newly registered aliases, as buildColumnReference() already does.
            $this->state->tableAlias = $tableAlias;
            $this->state->aliasCheck = $aliasCheck;
        }

        if (ColumnTypeDetector::isComplexExpression($column)) {
            $runtimeAliasMap = $tableAlias;
            if (!empty($table) && !empty($alias)) {
                $runtimeAliasMap[$table] = $alias;
            }
            $fallbackKey = $table ?? array_key_first($tableAlias) ?? '';

            $parser = new SqlExpressionParser($column);
            return $parser->parseAndBuild($fallbackKey, false, $runtimeAliasMap);
        }

        // Plain column names are concatenated into SQL, so they must be simple identifiers.
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_$]*$/', $column)) {
            throw new BadQueryArgumentException("Invalid column name '{$column}'.");
        }

        return !empty($alias) ? $alias . '.' . $column : $column;
    }

    private function buildParameterValue(array $condition, TablesAliasHelper $tableHelper): string
    {
        $rawValue = $condition['right'];

        if ($this->isInMethod() && is_array($rawValue)) {
            return $this->buildParameterList($rawValue, $condition, $tableHelper);
        }

        return $this->buildSingleParameter($rawValue, $condition, $tableHelper);
    }

    private function buildParameterList(array $values, array $condition, TablesAliasHelper $tableHelper): string
    {
        if ($values === []) {
            throw new BadQueryArgumentException("Empty value list for '{$condition['left']}'.");
        }

        $entity = $this->resolveEntity();
        $parameterNames = [];
        foreach ($values as $index => $value) {
            $parameterNames[] = $this->createParameter($value, $condition['left'], $tableHelper, $index, $entity);
        }

        return '(' . implode(', ', $parameterNames) . ')';
    }

    private function buildSingleParameter(mixed $value, array $condition, TablesAliasHelper $tableHelper): string
    {
        // Only strict `FUNC()` / `FUNC(col, col2)` calls are emitted raw (see SqlFunction::isSqlFunction).
        // Operators are never passed through as values anymore.
        if (SqlFunction::isSqlFunction($value)) {
            return trim((string) $value);
        }

        return $this->createParameter($value, $condition['left'], $tableHelper, null, $this->resolveEntity());
    }

    private function resolveEntity(): Entity
    {
        $entity = $this->em->getEntity();

        if ($entity instanceof CollectionInterface || (is_array($entity) && ArrayUtils::isObjectList($entity))) {
            $entity = $entity[0] ?? null;
        }

        if (!$entity instanceof Entity) {
            throw new RuntimeException('Cannot resolve an entity to normalize parameter values.');
        }

        return $entity;
    }

    private function isInMethod(): bool
    {
        $inMethods = array_merge(
            SqlBuilderMethodRegistry::getMethodsForOperator(SqlOperator::IN),
            SqlBuilderMethodRegistry::getMethodsForOperator(SqlOperator::NOT_IN),
        );

        return in_array($this->method, $inMethods, true);
    }

    private function extractKeyColumns(array $conditions): array
    {
        return array_filter($conditions, static fn ($item) => !$item instanceof Closure);
    }
}