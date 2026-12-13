<?php

declare(strict_types=1);

final class TablesAliasHelper
{
    private array $tables = [];
    private array $conditionIndex = [];
    private array $logicalToPhysicalMap = [];
    private array $joinedMap = [];
    private array $nestedRelationships = [];
    private array $aliasParentMap = [];
    private ?string $table = null;
    private ?string $joinContext = null;
    private bool $isJoincontext = false;
    private ?string $fromTable = null;
    private ?string $toTable = null;
    private string $quoteChar = '`';
    private ?string $customAlias = null;

    public function __construct(private Token $token)
    {
    }

    public function reset(): void
    {
        $this->tables = [];
        $this->conditionIndex = [];
        $this->logicalToPhysicalMap = [];
        $this->nestedRelationships = [];
        $this->aliasParentMap = [];
        $this->joinedMap = [];
        $this->table = null;
        $this->fromTable = null;
        $this->toTable = null;
        $this->joinContext = null;
        $this->isJoincontext = false;
        // customAlias is intentionally NOT cleared here (original behavior; get() consumes it).
    }

    public function get(string $tbl, array &$tableAlias, array &$aliasCheck): array
    {
        if ($tbl === '') {
            throw new InvalidArgumentException('Table name cannot be empty in TablesAliasHelper::get()');
        }

        if (!empty($this->customAlias)) {
            $physicalTable = $this->getPhysicalTable($tbl);
            $alias = $this->customAlias;

            $tableAlias[$tbl] = $alias;
            if (!in_array($alias, $aliasCheck, true)) {
                $aliasCheck[] = $alias;
            }
            $this->customAlias = null;
            return [$physicalTable, $alias];
        }

        if ($this->joinContext
            && $this->getPhysicalTable($this->joinContext) === $tbl
            && array_key_exists($this->joinContext, $tableAlias)) {
            return [$this->getPhysicalTable($this->joinContext), $tableAlias[$this->joinContext]];
        }

        if (array_key_exists($tbl, $tableAlias)) {
            return [$this->getPhysicalTable($tbl), $tableAlias[$tbl]];
        }

        $physicalTable = $this->getPhysicalTable($tbl);
        $alias = $this->generateBaseAlias($tbl, $physicalTable, $tableAlias);

        if ($this->isJoincontext) {
            $alias = $this->generateJoinAlias($alias, $aliasCheck);
            $this->trackNestedRelationship($tbl, $physicalTable);
        } elseif (isset($tableAlias[$physicalTable])) {
            $alias = $tableAlias[$physicalTable];
        }

        $alias = $this->ensureAliasUnique($alias, $aliasCheck);
        $tableAlias[$tbl] = $alias;

        if ($this->isJoincontext && $this->table) {
            $this->joinedMap[$this->table][$tbl] = $physicalTable;
            $this->aliasParentMap[$alias] = [$this->table, $tbl];
        }

        if (!in_array($alias, $aliasCheck, true)) {
            $aliasCheck[] = $alias;
        }

        return [$physicalTable, $alias];
    }

    public function mapTableColumn(string|int $logicalTable, int $position = 0): array
    {
        if (is_string($logicalTable)) {
            $trimmed = trim($logicalTable);

            // Functions / complex expressions are returned intact against the default table.
            if (ColumnTypeDetector::isComplexExpression($trimmed)) {
                return [$this->defaultTableFor($position), $trimmed];
            }

            $parts = explode($this->separator($trimmed), $trimmed);

            if (count($parts) === 2) {
                return [$parts[0], $parts[1]];
            }

            if (count($parts) === 1) {
                return [$this->defaultTableFor($position), $parts[0]];
            }
        }

        return [$this->getDefaultTable(), (string) $logicalTable];
    }

    public function resolveColumn(string $columnStr, QueryState $state): string
    {
        if (!str_contains($columnStr, '.')) {
            return $columnStr;
        }

        [$prefix, $col] = explode('.', $columnStr, 2);

        $logicalName = array_search($prefix, $state->logicalToPhysicalMap);

        // array_search returns false when missing, but a key of 0 / '' is a valid hit.
        if ($logicalName !== false) {
            return $logicalName . '.' . $col;
        }

        return $columnStr;
    }

    public function extractColumnName(?string $condition): string
    {
        if ($condition === null) {
            return '';
        }
        $parts = explode($this->separator($condition), $condition);
        return count($parts) === 2 ? $parts[1] : $parts[0];
    }

    public function generateUniqueParameterName(string $baseName, array $existingParameters): string
    {
        $counter = 1;
        $name = $this->normalizeParameterName($baseName);

        while (array_key_exists($name, $existingParameters)) {
            $name = $this->normalizeParameterName($baseName . '_' . $counter);
            $counter++;
        }

        return $name;
    }

    public function separator(string $str): string
    {
        return str_contains($str, '|') ? '|' : '.';
    }

    public function getLogicalToPhysicalMap(): array
    {
        return $this->logicalToPhysicalMap;
    }

    public function setLogicalToPhysicalMap(array $map): self
    {
        $this->logicalToPhysicalMap = $map;
        return $this;
    }

    public function setTable(?string $table): self
    {
        $this->table = $table;
        return $this;
    }

    public function setJoinContext(?string $joinContext): self
    {
        $this->joinContext = $joinContext;
        return $this;
    }

    public function setJoinMapping(?string $from = null, ?string $to = null): void
    {
        $this->fromTable = $from;
        $this->toTable = $to;
    }

    public function setTables(array $tables): self
    {
        $this->tables = $tables;
        return $this;
    }

    public function setConditionIndex(array $conditionIndex): self
    {
        $this->conditionIndex = $conditionIndex;
        return $this;
    }

    public function getToken(): Token
    {
        return $this->token;
    }

    public function getJoinedMap(): array
    {
        return $this->joinedMap;
    }

    /**
     * NOTE: get() stores $joinedMap[from][logicalTo] = physicalTo (keyed),
     * while this appends to a list. hasJoined() checks values, so it works for both
     * as long as $toTable is the physical table name.
     */
    public function addJoinedRelation(string $fromTable, string $toTable): self
    {
        $this->joinedMap[$fromTable][] = $toTable;
        return $this;
    }

    public function hasJoined(string $fromTable, string $toTable): bool
    {
        return isset($this->joinedMap[$fromTable])
            && in_array($toTable, $this->joinedMap[$fromTable], true);
    }

    public function isJoincontext(bool $isJoincontext = true): self
    {
        $this->isJoincontext = $isJoincontext;
        return $this;
    }

    public function getNestedRelationships(): array
    {
        return $this->nestedRelationships;
    }

    public function getAliasParentMap(): array
    {
        return $this->aliasParentMap;
    }

    public function getParentOfAlias(string $alias): ?array
    {
        return $this->aliasParentMap[$alias] ?? null;
    }

    public function isNestedRelationship(string $tableName): bool
    {
        return str_contains($tableName, '.');
    }

    public function extractParentTable(string $tableName): string
    {
        return str_contains($tableName, '.') ? explode('.', $tableName, 2)[0] : $tableName;
    }

    public function extractChildTable(string $tableName): string
    {
        return str_contains($tableName, '.') ? explode('.', $tableName, 2)[1] : $tableName;
    }

    public function getLogicalTable(string $column): array
    {
        $parts = explode('.', $column);
        if (count($parts) > 1) {
            $trailingColumn = end($parts);

            if (is_numeric($trailingColumn)) {
                return [null, $column];
            }

            array_pop($parts);
            return [implode('.', $parts), $trailingColumn];
        }
        return [null, $column];
    }

    public function getPhysicalTable(string $logicalTable): string
    {
        $targetTable = str_contains($logicalTable, '.')
            ? (string) array_slice(explode('.', $logicalTable), -1)[0]
            : $logicalTable;

        $table = str_replace('_join_', '', $targetTable);

        if (str_contains($table, '_logical_')) {
            return explode('_logical_', $table)[0];
        }

        return $table;
    }

    public function setQuoteChar(string $quoteChar): self
    {
        $this->quoteChar = $quoteChar;
        return $this;
    }

    public function quote(string $identifier): string
    {
        if ($identifier === '*') {
            return '*';
        }

        if (str_contains($identifier, '.')) {
            return implode('.', array_map([$this, 'quote'], explode('.', $identifier)));
        }

        return $this->quoteChar
            . str_replace($this->quoteChar, $this->quoteChar . $this->quoteChar, $identifier)
            . $this->quoteChar;
    }

    public function setCustomAlias(?string $customAlias): self
    {
        $this->customAlias = $customAlias;
        return $this;
    }

    private function defaultTableFor(int $position): string
    {
        return ($position === 0 && $this->fromTable)
            ? $this->fromTable
            : ($this->toTable ?? $this->getDefaultTable());
    }

    private function normalizeParameterName(string $name): string
    {
        return 'p_' . preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower($name));
    }

    private function generateBaseAlias(string $tbl, string $physicalTable, array $tableAlias): string
    {
        if ($this->isNestedRelationship($tbl)) {
            $childTable = $this->extractChildTable($tbl);
            return $tableAlias[$childTable] ?? $this->getFirstchar($childTable);
        }

        return $tableAlias[$physicalTable] ?? $this->getFirstchar($physicalTable);
    }

    private function getFirstchar(string $str): string
    {
        if (preg_match('/[a-zA-Z0-9_]/', $str, $m)) {
            return strtolower($m[0]);
        }

        throw new InvalidArgumentException("No valid alias character found in string: {$str}");
    }

    /**
     * ORIGINAL numbering semantics kept on purpose: any existing alias that starts with
     * the base letter and ends in digits (e.g. "u", "users1", "uc3") bumps the counter.
     * A stricter /^u(\d+)$/ match would be cleaner but can change alias numbers in generated SQL.
     */
    private function generateJoinAlias(string $baseAlias, array $aliasCheck): string
    {
        $maxCounter = 1;

        foreach ($aliasCheck as $existingAlias) {
            if (
                str_starts_with((string) $existingAlias, $baseAlias)
                && preg_match('/\d+$/', (string) $existingAlias, $matches)
            ) {
                $maxCounter = max($maxCounter, (int) $matches[0]);
            }
        }

        return $baseAlias . ($maxCounter + 1);
    }

    private function ensureAliasUnique(string $alias, array $aliasCheck): string
    {
        $originalAlias = $alias;
        $counter = 1;

        while (in_array($alias, $aliasCheck, true) || is_numeric($alias)) {
            $alias = $originalAlias . $counter;
            $counter++;
            if ($counter > 100) {
                return $originalAlias . '_' . uniqid();
            }
        }

        return $alias;
    }

    private function trackNestedRelationship(string $tableName, string $physicalTable): void
    {
        if ($this->isNestedRelationship($tableName)) {
            $parentTable = $this->extractParentTable($tableName);
            $childTable = $this->extractChildTable($tableName);
            $this->nestedRelationships[$parentTable][$childTable] = $physicalTable;
        }
    }

    private function getDefaultTable(): string
    {
        if (!empty($this->joinContext)) {
            return $this->joinContext;
        }

        if (!empty($this->tables)) {
            $defaultTable = array_key_first($this->tables);
            if (!empty($defaultTable)) {
                return (string) $defaultTable;
            }
        }

        throw new RuntimeException('No tables available for alias generation.');
    }
}