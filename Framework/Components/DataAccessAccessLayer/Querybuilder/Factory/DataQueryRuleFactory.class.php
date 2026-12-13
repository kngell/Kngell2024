<?php

declare(strict_types=1);

class DataQueryRuleFactory extends AbstractRulesFactory implements RuleFactoryInterface
{
    public function supports(SqlStatement $statement): bool
    {
        return $statement === SqlStatement::SELECT;
    }

    public function create(string $method, mixed $data, ?string $customAlias): QueryRulesInterface
    {
        if (SqlBuilderMethodRegistry::isValidMethod($method)) {
            if (SqlBuilderMethodRegistry::isOnMethod($method)) {
                return $this->createOnRules($method, $data, $customAlias);
            }

            $clause = SqlBuilderMethodRegistry::getClauseContext($method);

            return $this->createFromClause($clause, $method, $data, $customAlias);
        }

        return $this->createFromMethodName($method, $data, $customAlias);
    }

    protected function initialize(QueryRulesInterface $rule): QueryRulesInterface
    {
        if (method_exists($rule, 'initialize')) {
            $rule->initialize($this->state);
        }

        return $rule;
    }

    private function createOnRules(string $method, mixed $data, ?string $customAlias = null): QueryRulesInterface
    {
        return match (true) {
            in_array(strtoupper($method), ['FROM', 'INNER'], true) && ($this->component->getBulkUpdateType() !== null) =>
                $this->createBulkRowStrategy($method, $data),

            default => $this->initialize(new OnRule(
                $data,
                $this->em,
                $method,
                $this->state,
                new ConditionNormalizer(),
                $customAlias,
            )),
        };
    }

    private function createBulkRowStrategy(string $method, mixed $data): QueryRulesInterface
    {
        $bulkRow = $this->bulkRowFactory->create(
            em: $this->em,
            method: $method,
            state: $this->state,
            data: $data,
            strategy: $this->component->getBulkUpdateType(),
        );

        return $this->initialize($bulkRow);
    }

    private function createGroupByRules(string $method, mixed $data, ?string $customAlias = null): QueryRulesInterface
    {
        return $this->initialize(new GroupByRule(
            $data,
            $this->em,
            $method,
            $this->state,
            $customAlias,
        ));
    }

    private function createFromClause(SqlClause $clause, string $method, mixed $data, ?string $customAlias = null): QueryRulesInterface
    {
        return match ($clause) {
            SqlClause::WHERE,
            SqlClause::HAVING => $this->initialize(new WhereRule(
                $data,
                $this->em,
                $method,
                $this->state,
                new ConditionNormalizer(),
                $customAlias,
            )),

            SqlClause::LIMIT => $this->initialize(new LimitRule(
                $data,
                $this->em,
                $method,
                $this->state,
                $customAlias,
            )),

            SqlClause::OFFSET => $this->initialize(new OffsetRule(
                $data,
                $this->em,
                $method,
                $this->state,
                $customAlias,
            )),

            SqlClause::ORDER_BY => $this->initialize(new OrderByRule(
                $data,
                $this->em,
                $method,
                $this->state,
                $customAlias,
            )),

            SqlClause::GROUP_BY => $this->createGroupByRules($method, $data, $customAlias),

            SqlClause::FROM => $this->handleFromClause($method, $data, $customAlias),

            SqlClause::SELECT,
            SqlClause::INTO,
            SqlClause::VALUES => throw new LogicException(
                "Clause '{$clause->name}' does not require a condition rule",
            ),

            default => throw new InvalidArgumentException(
                'No rule implemented for SQL clause: ' . $clause->name,
            ),
        };
    }

    private function handleFromClause(string $method, mixed $data, ?string $customAlias = null): QueryRulesInterface
    {
        if (SqlBuilderMethodRegistry::isFromMethod($method) || SqlMethodCategory::isFromMethod($method)) {
            return $this->createOnRules($method, $data, $customAlias);
        }

        throw new LogicException(
            "FROM clause operation '{$method}' does not have a rule implementation",
        );
    }

    private function createFromMethodName(string $method, mixed $data, ?string $customAlias = null): QueryRulesInterface
    {
        $methodKey = strtolower($method);

        if (str_contains($methodKey, 'where') || str_contains($methodKey, 'value')) {
            return $this->initialize(new WhereRule(
                $data,
                $this->em,
                $method,
                $this->state,
                new ConditionNormalizer(),
                $customAlias,
            ));
        }

        if (str_starts_with($methodKey, 'having')) {
            return $this->initialize(new WhereRule(
                $data,
                $this->em,
                $method,
                $this->state,
                new ConditionNormalizer(),
                $customAlias,
            ));
        }

        if (str_starts_with($methodKey, 'on')) {
            return $this->createOnRules($method, $data, $customAlias);
        }

        if (str_starts_with($methodKey, 'groupby')) {
            return $this->createGroupByRules($method, $data, $customAlias);
        }

        if ($methodKey === 'limit') {
            return $this->initialize(new LimitRule(
                $data,
                $this->em,
                $method,
                $this->state,
                $customAlias,
            ));
        }

        if ($methodKey === 'offset') {
            return $this->initialize(new OffsetRule(
                $data,
                $this->em,
                $method,
                $this->state,
                $customAlias,
            ));
        }

        throw new InvalidArgumentException(
            "Unknown method '{$method}'. No rule mapping found.",
        );
    }
}
