<?php

declare(strict_types=1);

class QueryState
{
    public function __construct(
        public array $tableAlias = [],
        public array $aliasCheck = [],
        public array $parameters = [],
        public array $logicalToPhysicalMap = [],
        public array $tables = [],
        public ?string $joinContext = null,
        public bool $withAlias = false,
        public bool $distinct = false,
        public bool $isSubquery = false,
        public ?string $subqueryMainTable = null,
        public bool $isUpdate = false,
        public bool $hasSetContent = true,
    ) {
    }

    public function merge(self $other): self
    {
        // The child usually received this very object via prepareChild(); nothing to merge.
        if ($other === $this) {
            return $this;
        }

        return new self(
            tableAlias: array_replace($this->tableAlias, $other->tableAlias),
            aliasCheck: [...$this->aliasCheck, ...$this->addAliasCheck($other->aliasCheck)],
            parameters: array_replace($this->parameters, $other->parameters),
            logicalToPhysicalMap: array_replace($this->logicalToPhysicalMap, $other->logicalToPhysicalMap),
            tables: $this->mergeTables($this->tables, $other->tables),
            joinContext: $other->joinContext ?? $this->joinContext,
            withAlias: $other->withAlias || $this->withAlias,
            distinct: $other->distinct || $this->distinct,
            isSubquery: $other->isSubquery || $this->isSubquery,
            subqueryMainTable: $other->subqueryMainTable ?? $this->subqueryMainTable,
            isUpdate: $other->isUpdate || $this->isUpdate,
            hasSetContent: $other->hasSetContent && $this->hasSetContent,
        );
    }

    public function addParameter(string $baseName, mixed $value): string
    {
        $parameterName = $this->generateUniqueParameterName($baseName);
        $this->parameters[$parameterName] = $value;
        return $parameterName;
    }

    public function withLogicalToPhysicalMap(array $logicalToPhysicalMap): self
    {
        $new = clone $this;
        $new->logicalToPhysicalMap = $logicalToPhysicalMap;
        return $new;
    }

    public function withJoinContext(?string $joinContext): self
    {
        $new = clone $this;
        $new->joinContext = $joinContext;
        return $new;
    }

    public function withTableAlias(array $tableAlias): self
    {
        $new = clone $this;
        $new->tableAlias = $tableAlias;
        return $new;
    }

    public function withAlias(bool $withAlias): self
    {
        $new = clone $this;
        $new->withAlias = $withAlias;
        return $new;
    }

    public function withAliasCheck(array $aliasCheck): self
    {
        $new = clone $this;
        $new->aliasCheck = $aliasCheck;
        return $new;
    }

    /** Immutable counterpart of distinct(). */
    public function withDistinct(bool $distinct): self
    {
        $new = clone $this;
        $new->distinct = $distinct;
        return $new;
    }

    /**
     * Kept mutating (returns $this) so existing callers don't break.
     * Prefer withDistinct() in new code.
     */
    public function distinct(bool $distinct): self
    {
        $this->distinct = $distinct;
        return $this;
    }

    public function isInitialized(): bool
    {
        return $this->tableAlias !== []
            || $this->aliasCheck !== []
            || $this->parameters !== []
            || $this->logicalToPhysicalMap !== [];
    }

    /** Aliases from $aliasCheck that this state doesn't have yet. */
    public function addAliasCheck(array $aliasCheck): array
    {
        return array_values(array_diff($aliasCheck, $this->aliasCheck));
    }

    private function mergeTables(array $a, array $b): array
    {
        if (array_is_list($a) && array_is_list($b)) {
            return array_values(array_unique([...$a, ...$b], SORT_REGULAR));
        }
        return array_replace($a, $b);
    }

    private function generateUniqueParameterName(string $baseName): string
    {
        $counter = 1;
        $name = $this->normalizeParameterName($baseName);

        while (array_key_exists($name, $this->parameters)) {
            $name = $this->normalizeParameterName($baseName . '_' . $counter);
            $counter++;
        }

        return $name;
    }

    private function normalizeParameterName(string $name): string
    {
        return 'p_' . preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower($name));
    }
}