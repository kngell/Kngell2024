<?php

declare(strict_types=1);

class BulkCaseWhen extends AbstractBulkRow
{
    protected function buildBulkSql(array $data): string
    {
        $keyField = $this->em->getEntityKeyField();
        $tableHelper = $this->createTableHelper([$keyField]);
        $columns = [];

        foreach ($data as $row) {
            foreach (array_keys($row) as $column) {
                if ($column !== $keyField) {
                    $columns[$column] = true;
                }
            }
        }
        $columns = array_keys($columns);
        if ($columns === []) {
            return '';
        }

        $setClauses = [];
        foreach ($columns as $column) {
            $collector = new CaseExpressionCollector(
                em: $this->em,
                statement: SqlStatement::UPDATE,
                bulkUpdateType: BulkUpdateType::CASE_WHEN,
            );
            $collector->case('');

            $hasBranches = false;
            foreach ($data as $rowIndex => $row) {
                if (!array_key_exists($column, $row)) {
                    continue;
                }

                $entity = $this->getEntityForRow($rowIndex);
                $valParam = $this->createParameter(
                    $row[$column],
                    $column,
                    $tableHelper,
                    $rowIndex,
                    $entity,
                );

                $collector
                    ->when($keyField, '=', $row[$keyField])
                    ->then($valParam);
                $hasBranches = true;
            }

            if (!$hasBranches) {
                continue;
            }

            $quotedColumn = $tableHelper->quote($column);

            [$physicalTable, $alias] = $tableHelper->get($this->em->table(), $this->state->tableAlias, $this->state->aliasCheck);
            $elseColumn = $alias . '.' . $quotedColumn;

            $collector
                 ->else($elseColumn)
                 ->end();

            $this->prepareSubQueryState($collector);
            $caseSql = $collector->build();
            $this->mergeSubQueryState($collector);

            // $this->state = $this->state->merge($collector->getState());

            $setClauses[] = $quotedColumn . ' = ' . $caseSql;
        }

        if ($setClauses === []) {
            return '';
        }
        return implode(', ', $setClauses);
    }

    public static function supports(EntityManagerInterface $em): bool
    {
        return true;
    }
}