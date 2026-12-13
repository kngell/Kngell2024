<?php

declare(strict_types=1);

class QueryBuilder extends AbstractQueryBuilder implements SqlCompositeQueryBuilderInterface
{
    public function raw(string $sql): SqlRawQueryBuilderInterface
    {
        $query = new SqlRawQuery($this->em);
        $this->register($query, __FUNCTION__);
        return $query->raw($sql);
    }

    public function select(string|array|Closure ...$columns): SqlSelectQueryBuilderInterface
    {
        $query = (new SqlSelectQuery($this->em, $this->isBulkQuery))->select($columns);
        $this->inheritQueryMap($query);
        $this->register($query, __FUNCTION__);
        return $query;
    }

    public function selectWithAlias(string|array|Closure ...$columns): SqlSelectQueryBuilderInterface
    {
        $query = new SqlSelectQuery($this->em, $this->isBulkQuery);
        $query->withAlias()->select($columns);
        $this->inheritQueryMap($query);
        $this->register($query, __FUNCTION__);
        return $query;
    }

    public function selectDistinct(string|array|Closure ...$columns): SqlSelectQueryBuilderInterface
    {
        $query = new SqlSelectQuery($this->em, $this->isBulkQuery);
        $query->distinct()->select($columns);
        $this->inheritQueryMap($query);
        $this->register($query, __FUNCTION__);
        return $query;
    }

    public function selectDistinctCount(string|array|Closure ...$columns): SqlSelectQueryBuilderInterface
    {
        $query = new SqlSelectQuery($this->em, $this->isBulkQuery);
        $query->distinctCount()->select($columns);
        $this->inheritQueryMap($query);
        $this->register($query, __FUNCTION__);
        return $query;
    }

    public function selectDistinctWithAliases(string|array|Closure ...$columns): SqlSelectQueryBuilderInterface
    {
        $query = new SqlSelectQuery($this->em, $this->isBulkQuery);
        $query->withAlias()->distinct()->select($columns);
        $this->inheritQueryMap($query);
        $this->register($query, __FUNCTION__);
        return $query;
    }

    public function with(string $cteTableName): SqlCteSelectQueryBuilderInterface
    {
        return $this->cteQuery($cteTableName, __FUNCTION__);
    }

    public function withRecursive(string $cteTableName): SqlCteSelectQueryBuilderInterface
    {
        return $this->cteQuery($cteTableName, __FUNCTION__);
    }

    public function case(mixed ...$conditions): CaseExpressionBuilderInterface
    {
        return $this->caseExpression(__FUNCTION__, $conditions);
    }

    public function when(mixed ...$conditions): CaseExpressionBuilderInterface
    {
        return $this->caseExpression(__FUNCTION__, $conditions);
    }

    public function update(null|string|Closure $table = null): SqlUpdateQueryBuilderInterface
    {
        $query = (new SqlUpdateQuery($this->em, $this->isBulkQuery))->update($table);
        $this->register($query, __FUNCTION__);
        return $query;
    }

    public function bulkUpdate(null|string|Closure $table = null, null|BulkUpdateType $type = null): SqlUpdateQueryBuilderInterface
    {
        $this->isBulkQuery = true;
        $query = (new SqlUpdateQuery($this->em, $this->isBulkQuery))->bulkUpdate($table, $type);
        $this->register($query, __FUNCTION__);
        return $query;
    }

    public function insert(mixed ...$data): SqlInsertQueryBuilderInterface
    {
        $query = (new SqlInsertQuery($this->em))->insert($data);
        $this->register($query, __FUNCTION__);
        return $query;
    }

    // NOTE: $alias is accepted (interface) but not used. Pass it to deleteFrom() if that supports it.
    public function delete(null|string|Closure $table = null, null|string $alias = null): SqlDeleteQueryBuilderInterface
    {
        $query = (new SqlDeleteQuery($this->em))->deleteFrom($table);
        $this->register($query, __FUNCTION__);
        return $query;
    }

    public function createTable(string $table): SqlDdlQueryBuilderInterface
    {
        $query = new SqlDdlQuery($this->em);
        $query->setMethod(SqlStatement::CREATE->value);
        $query->setTable($table); // confirm this is how SqlDdlQuery receives the table name
        $this->register($query, __FUNCTION__);
        return $query;
    }

    public function setStatementContext(?SqlStatement $statementContext): static
    {
        $this->statementContext = $statementContext;
        return $this;
    }

    private function cteQuery(string $cteTableName, string $method): SqlCteSelectQueryBuilderInterface
    {
        $query = new SqlCteSelectQuery($this->em);
        $this->inheritQueryMap($query);

        match ($method) {
            'with' => $query->with($cteTableName),
            'withRecursive' => $query->withRecursive($cteTableName),
            default => throw new InvalidArgumentException("Unsupported CTE method '{$method}'."),
        };

        $this->register($query, $method);
        return $query;
    }

    private function caseExpression(string $method, array $conditions): CaseExpressionBuilderInterface
    {
        $last = $this->lastComponent();
        $statement = $last?->getStatement() ?? $this->statementContext;

        $query = (new CaseExpressionCollector($this->em, $statement))->$method($conditions);

        if ($last !== null) {
            $query->setQueryMap($last->getQueryMap());
        }

        $this->register($query, $method);
        return $query;
    }

    private function lastComponent(): ?SqlComponent
    {
        $key = array_key_last($this->executedComponents);
        return $key === null ? null : $this->executedComponents[$key];
    }

    private function inheritQueryMap(SqlComponent $query): void
    {
        $last = $this->lastComponent();
        if ($last !== null) {
            $query->setQueryMap($last->getQueryMap());
        }
    }

    private function register(SqlComponent $query, string $method): void
    {
        $this->registerComponent($query, $method);
        $this->em->setQueryBuilder($this);
    }
}