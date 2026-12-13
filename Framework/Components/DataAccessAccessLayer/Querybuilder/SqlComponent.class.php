<?php

declare(strict_types=1);

abstract class SqlComponent
{
    use QueryBuilderGettersAndSettersTrait;

    protected CollectionInterface $children;
    protected ?SqlComponent $parent = null;
    protected QueryState $state;
    protected string $query = '';
    protected ?TablesAliasHelper $helper = null;
    protected null|string|Closure $table = null;
    protected ?StatementType $context = null;
    protected bool $withAlias = false;
    protected bool $distinct = false;
    protected bool $distinctCount = false;
    protected ?string $customAlias = null;
    protected ?string $method = null;
    protected ?string $joinContext = null;
    protected ?string $logicalLink = null;
    protected ?string $entryMethod = null;
    protected array $queryMap = [];
    protected float $buildTimeMs = 0;

    public function __construct(
        protected null|SqlStatement $sqlStatement = null,
        protected null|EntityManagerInterface $em = null,
    ) {
        $this->state = new QueryState();
        $this->children = new Collection();
    }

    abstract public function build(): string;

    public function add(SqlComponent $query): void
    {
        // Base implementation - overridden in composites
    }

    public function remove(SqlComponent $query): void
    {
        // Base implementation - overridden in composites
    }

    public function execute(): null|QueryResult
    {
        if ($this->em !== null) {
            return $this->em->persist()->getQueryResult();
        }
        return null;
    }

    public function getBulkUpdateType(): ?BulkUpdateType
    {
        return null;
    }

    public function getPrefix(): string
    {
        return '';
    }

    public function getSuffix(): string
    {
        return '';
    }

    public function isComposite(): bool
    {
        return false;
    }

    public function resetState(): static
    {
        $this->state = new QueryState();
        $this->query = '';
        $this->distinct = false;
        $this->logicalLink = null;
        $this->joinContext = null;
        $this->method = null;
        $this->children->clear();
        $this->helper?->reset();
        return $this;
    }

    public function setLogicalLink(?string $link): void
    {
        $this->logicalLink = $link;
    }

    public function getLogicalLink(): ?string
    {
        return $this->logicalLink;
    }

    public function getTableAlias(): array
    {
        return $this->state->tableAlias;
    }

    public function getParameters(): array
    {
        return $this->state->parameters;
    }

    public function getAliasCheck(): array
    {
        return $this->state->aliasCheck;
    }

    public function getLogicalToPhysicalMap(): array
    {
        return $this->state->logicalToPhysicalMap;
    }

    public function getTables(): array
    {
        return $this->state->tables;
    }

    public function getState(): QueryState
    {
        return $this->state;
    }

    public function getRules(): ?QueryRulesInterface
    {
        return null;
    }

    public function getSqlClause(): null|SqlClause|SqlCteClause
    {
        return null;
    }

    /**
     * Pass the parent's shared dependencies down to this component.
     * A value already set on the child is kept when the parent supplies none.
     */
    public function initializeWithDependencies(
        TablesAliasHelper $helper,
        QueryState $initialState,
        ?string $customAlias = null,
        ?array $queryMap = null,
    ): void {
        $this->helper = $helper;
        $this->state = $initialState;
        $this->customAlias = $customAlias ?? $this->customAlias;
        if ($queryMap !== null && $queryMap !== []) {
            $this->queryMap = $queryMap;
        }
    }

    public function setEntityManager(?EntityManagerInterface $em): static
    {
        $this->em = $em;
        return $this;
    }

    public function prepareChild(SqlComponent $child): void
    {
        if ($this->helper !== null) {
            $child->initializeWithDependencies($this->helper, $this->state, $this->customAlias, $this->queryMap);
        }
    }

    public function mergeChildState(SqlComponent $child): void
    {
        $this->state = $this->state->merge($child->getState());
    }

    public function setQueryMap(array $queryMap): static
    {
        $this->queryMap = $queryMap;
        return $this;
    }

    public function getQueryMap(): array
    {
        return $this->queryMap;
    }

    /**
     * @param bool $interpolate Also return a display-only copy with parameter values substituted in.
     * @param bool $pretty      Line-break that display copy at major keywords (only used with $interpolate).
     *
     * rawSql is always the exact string sent to the database, and parameters
     * is always the separate bound-values array.
     */
    public function debugSql(bool $interpolate = false, bool $pretty = false): SqlDebugInfo
    {
        $sql = $this->query;

        $hasPrecedenceIssues = false;
        foreach ($this->children->all() as $child) {
            if ($child instanceof LogicalContainerInterface && $child->hasOrOperators()) {
                $hasPrecedenceIssues = true;
                break;
            }
        }

        $interpolated = null;
        if ($interpolate) {
            $interpolated = $this->interpolate($sql, $this->getParameters());
            if ($pretty) {
                $interpolated = $this->formatSql($interpolated);
            }
        }

        return new SqlDebugInfo(
            rawSql: $sql,
            interpolatedSql: $interpolated,
            parameters: $this->getParameters(),
            executionTimeMs: $this->buildTimeMs,
            metadata: [
                'type' => (CustomReflection::getInstance($this)->getClass())->getShortName(),
                'precedence_logic_detected' => $hasPrecedenceIssues,
            ],
        );
    }

    protected function getAliasPrefix(?string $alias): string
    {
        if ($this->customAlias !== null) {
            return $this->customAlias . '.';
        }
        return !empty($alias) ? $alias . '.' : '';
    }

    protected function addParameters(): void
    {
    }

    protected function addAliasCheck(array $aliasCheck): array
    {
        return $this->state->addAliasCheck($aliasCheck);
    }

    protected function wouldCreateCircularReference(SqlComponent $component): bool
    {
        $current = $this;
        while ($current !== null) {
            if ($current === $component) {
                return true;
            }
            $current = $current->getParent();
        }
        return false;
    }

    /**
     * Debug-only: substitute parameter values into the SQL. NEVER execute the result.
     */
    private function interpolate(string $sql, array $params): string
    {
        $map = [];
        foreach ($params as $name => $value) {
            $map[':' . ltrim((string) $name, ':')] = $this->debugLiteral($value);
        }
        // strtr tries the longest keys first, so :p_id_1 is not broken by :p_id
        return strtr($sql, $map);
    }

    private function debugLiteral(mixed $value): string
    {
        return match (true) {
            $value === null => 'NULL',
            is_bool($value) => $value ? '1' : '0',
            is_int($value), is_float($value) => (string) $value,
            $value instanceof DateTimeInterface => "'" . $value->format('Y-m-d H:i:s') . "'",
            is_array($value) => implode(', ', array_map(fn ($v) => $this->debugLiteral($v), $value)),
            default => "'" . str_replace("'", "''", (string) $value) . "'",
        };
    }

    /**
     * Basic SQL pretty-printer for the debug output. Longer keywords come first.
     */
    private function formatSql(string $sql): string
    {
        $pattern = '/\s+(LEFT JOIN|RIGHT JOIN|INNER JOIN|GROUP BY|ORDER BY|SELECT|FROM|WHERE|AND|OR|LIMIT|JOIN)\s+/';
        return preg_replace($pattern, "\n\$1 ", $sql) ?? $sql;
    }
}