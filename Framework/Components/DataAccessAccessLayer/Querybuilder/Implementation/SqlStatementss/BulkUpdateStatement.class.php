<?php

declare(strict_types=1);

class BulkUpdateStatement extends AbstractStatement
{
    private const StatementType TYPE = StatementType::BULK_UPDATE;

    private null|string $joinTable = null;

    public function __construct(
        array $updateMap = [],
        private array $joinMap = [],
        private array $onMap = [],
        array $queryFlow = [],
        ?EntityManagerInterface $em = null,
        private null|BulkUpdateType $bulkType = null,
    ) {
        parent::__construct(self::TYPE, $queryFlow, $em);
        $this->map = $updateMap;
        $this->table = $updateMap['table'] ?? null;
        $this->method = $updateMap['method'];
        $this->initialize();
    }

    public function build(): string
    {
        if ($this->table === null) {
            throw new QueryBuildException('UPDATE statement requires a table');
        }

        list($table, $alias) = $this->helper->get($this->table, $this->state->tableAlias, $this->state->aliasCheck);

        if (!empty($this->customAlias)) {
            $alias = $this->customAlias;
        }

        $parts = [$table . ' AS ' . $alias];
        $this->state->tables[$table] = $table;
        $this->state->isUpdate = true;

        $parts[] = parent::build();

        $this->query = implode(' ', $parts);

        if (array_key_exists('returning', $this->map)) {
            $fields = $this->map['returning']['fields'] ?? ['*'];
            $this->query .= ' RETURNING ' . implode(', ', $fields);
        }
        return $this->query;
    }

    protected function buildSpecificClause(string $clause): void
    {
        match($clause) {
            'from' => $this->buildFromGroup(),
            'set' => $this->buildSetClause(),
            'where' => $this->buildWhereClauseFromMap(),
            default => null
        };
    }

    private function buildFromGroup(): void
    {
        if ($this->bulkType === BulkUpdateType::CASE_WHEN) {
            return;
        }
        $builder = new FromGroupBuilder(
            em: $this->em,
            context: self::TYPE,
            map: $this->map,
            table: $this->table,
            method: $this->method,
            bulkType: $this->bulkType,
            data: fn () => $this->map['bulkData'] ?? null,
            joinMap: $this->joinMap,
            onMap: $this->onMap,
        );
        $fromGroup = $builder->getFromGroup();
        $this->add($fromGroup);
        $this->joinTable = $builder->getJoinTable();
    }

    private function buildSetClause(): void
    {
        $setClause = new SetClause(
            setData: $this->map['set']->getData(),
            hasMultiple: false,
            hasSingle: true,
            method: 'set',
            em: $this->em,
            sourceTable: $this->joinTable,
        );
        $setClause->setBulkUpdateType($this->bulkType)
        ->setContext(self::TYPE);
        $this->add($setClause->setBulkUpdateType($this->bulkType));
    }
}