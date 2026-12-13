<?php

declare(strict_types=1);

class JoinClause extends SqlQuery implements RegularClauseComponentInterface
{
    private const SqlClause CLAUSE = SqlClause::FROM;

    public function __construct(
        ?string $customAlias,
        string|Closure $table,
        bool $withAlias,
        private SqlSelectQueryBuilderInterface|Closure|null $selectQuery = null,
        ?EntityManagerInterface $em = null,
        ?string $method = null,
        private null|BulkUpdateType $type = null,
    ) {
        parent::__construct(self::CLAUSE, null, $em);
        $this->withAlias = $withAlias;
        $this->table = is_string($table) ? $table : '';
        $this->customAlias = $customAlias;
        $this->table = $table;
        $this->method = $method;
    }

    public function build(): string
    {
        if (!$this->helper) {
            throw new RuntimeException('TablesAliasHelper not initialized');
        }

        $parts = [];
        $query = $this->selectQuery;
        $innerSql = '';
        if ($query !== null) {
            if ($query instanceof Closure) {
                $query = new SqlRowClosure(
                    closure: $query,
                    em: $this->em,
                    method: $this->method,
                    bulkUpdateType: $this->type,
                    statementContext: $this->context,
                );
            }
            $this->prepareChild($query);
            $innerSql = '(' . $query->build() . ')';
            $this->mergeChildState($query);
        }

        $tableAlias = $this->state->tableAlias;
        $aliasCheck = $this->state->aliasCheck;

        if ($this->joinContext !== null) {
            $this->helper->isJoincontext();
            $this->helper->setJoinContext($this->joinContext);
        }

        list($table, $alias) = $this->helper->get($this->table, $tableAlias, $aliasCheck);

        if (!empty($this->customAlias)) {
            $alias = $this->customAlias;
        }

        $this->state->logicalToPhysicalMap[$this->table] = $table;

        if ($this->context === StatementType::BULK_UPDATE) {
            if ($this->type === BulkUpdateType::ROW_CONSTRUCTOR) {
                $columnsList = $query->getColumnList();
                $alias = $alias . '(' . $columnsList . ')';
            }
            $table = $innerSql;
        }

        if (!empty($this->customAlias)) {
            $alias = $this->customAlias;
        }

        $this->state->tableAlias = $tableAlias;
        $this->state->aliasCheck = $aliasCheck;

        $parts[] = $table . ' AS ' . $alias;
        $initial = true;
        foreach ($this->children as $child) {
            $this->prepareChild($child);
            $childSql = $child->build();
            $this->mergeChildState($child);

            if ($childSql === '') {
                continue;
            }

            $parts[] = $this->getConnector($child, $initial);
            $parts[] = $childSql;
            $initial = false;
        }

        $this->query = implode(' ', $parts);

        $this->state->joinContext = null;
        $this->helper->isJoincontext(false);
        $this->helper->setJoinContext(null);

        return $this->query;
    }

    public function getSqlClause(): ?SqlClause
    {
        if ($this->context === StatementType::BULK_UPDATE) {
            return null;
        }
        return SqlClause::tryFrom($this->method);
    }

    public function getTable(): string
    {
        return $this->table;
    }

    public function getLink(): string
    {
        $joinType = SqlJoinType::{$this->method};
        return str_replace('_', ' ', $joinType->value);
    }

    public function getContext(): null|StatementType
    {
        return $this->context;
    }

    private function getConnector(SqlComponent $child, bool $isFirstCondition = true): string
    {
        $rawLink = $child->getLogicalLink();
        $connector = SqlConditionLink::tryFrom($rawLink);

        if ($connector === null) {
            throw new InvalidArgumentException(
                sprintf('Invalid join condition link "%s" on %s.', get_debug_type($rawLink), $child::class),
            );
        }
        if ($isFirstCondition) {
            return $connector->asInitial()->value;
        }
        return $connector->asChained()->value;
    }
}
