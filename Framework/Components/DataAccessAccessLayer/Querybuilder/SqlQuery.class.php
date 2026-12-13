<?php

declare(strict_types=1);

abstract class SqlQuery extends SqlComponent
{
    protected null|SqlClause|SqlCteClause $sqlClause;
    protected null|DataStandardizerInterface $standardizer = null;
    protected null|ClauseStandardizerFactory $clauseStandardizer = null;
    protected array $queryFlow = [];
    protected bool $isClosure = false;

    // NOTE: duplicates SqlComponent::$table. Consider removing one of them.
    protected null|string|Closure $currentTable = null;
    protected array $clauseStandardiserArray = [];
    protected array $conditionsMap = [];

    public function __construct(
        null|SqlClause|SqlCteClause $sqlClause,
        null|SqlStatement $sqlStatement = null,
        null|EntityManagerInterface $em = null,
    ) {
        parent::__construct($sqlStatement, $em);
        $this->sqlClause = $sqlClause;
    }

    public function build(): string
    {
        $start = hrtime(true);
        $result = [];
        $previousClause = null;
        $whereClauseFound = false;

        foreach ($this->children as $child) {
            $currentClause = null;

            if ($child instanceof SqlStatementInterface) {
                $currentClause = $child->getStatement();
            } elseif ($child instanceof ClauseComponentInterface) {
                $currentClause = $child->getSqlClause();
            }

            if ($currentClause !== null && $currentClause !== $previousClause) {
                $this->addClauseKeyword($child, $currentClause, $result);
                $previousClause = $currentClause;
            }

            $this->prepareChild($child);
            $childQuery = $child->build();

            if ($childQuery !== '') {
                $isWhereCondition = ($child instanceof ConditionGroup || $child instanceof ConditionClause)
                    && $child->getSqlClause() === SqlClause::WHERE;

                if ($isWhereCondition) {
                    if (!$whereClauseFound) {
                        $result[] = str_replace('_', ' ', SqlClause::WHERE->name);
                        $whereClauseFound = true;
                    } else {
                        $result[] = $child->getLogicalLink() ?? '';
                    }
                }
                $result[] = $childQuery;
            }

            $this->mergeChildState($child);
        }

        $this->query = implode(' ', array_filter($result, static fn ($s) => $s !== '' && $s !== null));
        $this->buildTimeMs = (hrtime(true) - $start) / 1e6;

        return $this->query;
    }

    public function add(SqlComponent $component): void
    {
        if ($this->wouldCreateCircularReference($component)) {
            throw new LogicException('Adding this component would create a circular reference.');
        }
        $this->children->add($component);
        $component->setParent($this);
    }

    public function remove(SqlComponent $component): void
    {
        if ($this->children->valueExists($component)) {
            $this->children->removeByValue($component);
            $component->setParent(null);
        }
    }

    public function isComposite(): bool
    {
        return true;
    }

    public function getSqlClause(): null|SqlClause|SqlCteClause
    {
        return $this->sqlClause;
    }

    public function getQueryFlow(): array
    {
        return $this->queryFlow;
    }

    public function getEntityManager(): EntityManagerInterface
    {
        return $this->em ?? throw new LogicException('EntityManager has not been set.');
    }

    protected function validateQueryFlow(): void
    {
        // Override in subclasses.
    }

    protected function initializeComponents(): void
    {
        if ($this instanceof SqlRawQuery) {
            return;
        }

        $registry = new SqlFactoryRegistry($this, $this->em, $this->state);
        $this->standardizer = $registry->getStandardizer($this->sqlStatement);
        $this->clauseStandardizer = new ClauseStandardizerFactory();
    }

    protected function getClauseStandardizer(string $method): ?DataStandardizerInterface
    {
        $clause = SqlBuilderMethodRegistry::getClauseContext($method)?->value;

        if (!$clause) {
            return null;
        }

        // Cached per clause (WHERE, FROM, ON, ...). The instance is created for the
        // first method that hits the clause, then re-pointed with setMethod().
        if (!array_key_exists($clause, $this->clauseStandardiserArray)) {
            $this->clauseStandardiserArray[$clause] = $this->clauseStandardizer?->create($method);
        }

        $instance = $this->clauseStandardiserArray[$clause];
        $instance?->setMethod($method);

        return $instance;
    }

    protected function resolveMainTable(): string
    {
        $entity = $this->getEntityManager()->getEntity();

        if ($entity instanceof Entity) {
            return $entity->table();
        }

        if ($entity instanceof CollectionInterface) {
            $first = $entity->first();
            if ($first instanceof Entity) {
                return $first->table();
            }
            throw new RuntimeException('Unable to resolve main table: empty collection');
        }

        throw new RuntimeException('Unable to resolve main table');
    }

    protected function getUniqueTableName(string $method, string $table, array $map): array
    {
        $logicalName = $table;
        if (in_array($table, $map, true)) {
            $counter = 1;
            do {
                $logicalName = $table . '_logical_' . $counter;
                $counter++;
            } while (in_array($logicalName, $map, true) && $counter < 100);

            if (in_array($logicalName, $map, true)) {
                throw new RuntimeException("Unable to generate a unique logical name for table '{$table}'.");
            }
        }

        return [$logicalName, $method . '|' . $logicalName];
    }

    protected function isBulkUpdate(): bool
    {
        return in_array('bulkUpdate', $this->queryFlow, true);
    }

    private function addClauseKeyword(
        SqlComponent $child,
        SqlClause|SqlStatement|SqlCteClause $clause,
        array &$result,
    ): void {
        if ($clause instanceof SqlCteClause) {
            $clauseKeyword = $clause->value;
        } elseif ($clause instanceof SqlClause) {
            $clauseKeyword = $child->getPrefix() . str_replace('_', ' ', $clause->name) . $child->getSuffix();
        } else {
            $clauseKeyword = $clause->name;
        }

        // WHERE is emitted in build() together with the first condition.
        if ($clause !== SqlClause::WHERE) {
            $result[] = $clauseKeyword;
        }
    }
}