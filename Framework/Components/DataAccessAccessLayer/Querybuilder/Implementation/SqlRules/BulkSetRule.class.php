<?php

declare(strict_types=1);

class BulkSetRule extends AbstractRules implements QueryRulesInterface
{
    use ChangeDetectionTrait;

    private ?BulkUpdateType $bulkUpdateType = null;

    public function __construct(
        EntityManagerInterface $em,
        string $method,
        QueryState $state,
        private array $setData,
        private BulkRowFactory $bulkRowFactory,
        ?string $customAlias = null,
    ) {
        parent::__construct($em, $method, $customAlias, $state);
    }

    public function setBulkUpdateType(?BulkUpdateType $bulkUpdateType): self
    {
        $this->bulkUpdateType = $bulkUpdateType;
        return $this;
    }

    public function getRule(array $data): string
    {
        if ($this->bulkUpdateType === BulkUpdateType::CASE_WHEN) {
            return $this->buildCaseWhenSql($data);
        }
        return $this->buildCoalesceSql($data);
    }

    protected function normalize(array $arrayInput): array
    {
        if (ArrayUtils::isArrayList($arrayInput) || ArrayUtils::isObjectList($arrayInput)) {
            return $arrayInput;
        }
        throw new InvalidParameterException('The row value data must be an array of values');
    }

    /**
     * CASE_WHEN path: delegate to BulkRowFactory (single instantiation point
     * for all bulk row strategies), then merge its state back into ours.
     */
    private function buildCaseWhenSql(array $data): string
    {
        $rule = $this->bulkRowFactory->create(
            em: $this->em,
            method: $this->method ?? 'set',
            state: $this->state,
            data: $data,
            strategy: BulkUpdateType::CASE_WHEN,
        );

        if (!$rule instanceof QueryRulesInterface) {
            return '';
        }

        $rule->initialize($this->state);
        $sql = $rule->getRule($data);
        $this->state = $this->state->merge($rule->getState());

        return $sql;
    }

    /**
     * Existing COALESCE path (derived / temp table). Body unchanged.
     */
    private function buildCoalesceSql(array $data): string
    {
        $setParts = [];

        $setData = $this->getConsolidateDataWithIds($data);
        $normalized = $this->normalize($setData);

        if (empty($normalized)) {
            return '';
        }

        $helper = $this->createTableHelper();

        $allColumns = [];
        foreach ($normalized as $item) {
            foreach (array_keys($item) as $col) {
                $allColumns[$col] = true;
            }
        }
        $columnNames = array_keys($allColumns);

        $keyField = $this->em->getEntityKeyField();

        foreach ($columnNames as $column) {
            if ($column === $keyField) {
                continue;
            }
            $setParts[] = $this->buildSetColumn($column);
        }

        return implode(', ', $setParts);
    }

    private function buildSetColumn(string $columnName): string
    {
        $tableHelper = $this->createTableHelper();

        list($table, $column) = $tableHelper->mapTableColumn($columnName);

        list($table, $targetAlias) = $tableHelper->get($table, $this->state->tableAlias, $this->state->aliasCheck);
        $sourceTable = $this->state->joinContext;

        list($unused, $sourceAlias) = $tableHelper->get($sourceTable, $this->state->tableAlias, $this->state->aliasCheck);

        return sprintf(
            '%s.`%s` = COALESCE(%s.`%s`, %s.`%s`)',
            $targetAlias,
            $column,
            $sourceAlias,
            $column,
            $targetAlias,
            $column,
        );
    }
}