<?php

declare(strict_types=1);

trait BulkUpdateTrait
{
    public function bulkUpdate(
        null|string|Closure $table = null,
        mixed $data = null,
        array $conditions = [],
        ?BulkUpdateType $type = null,
        array $returning = [],
    ): void {
        if (empty($data) && !$this->em->hasData()) {
            throw new RepositoryException('No data to save!');
        }
        if ($returning !== []) {
            // Single-table RETURNING requires:
            //   1. A driver that supports it (checked here).
            //   2. The CASE_WHEN strategy (the only bulk strategy that emits
            //      a single-table UPDATE — all others produce a JOIN).
            if (!$this->isReturningSupported()) {
                throw new RepositoryException(sprintf(
                    'Bulk update with RETURNING is not supported on %s %s. '
                    . 'Remove the "returning" option, or upgrade to MariaDB 13+ / PostgreSQL.',
                    $this->em->getDriverName(),
                    $this->em->getServerVersion(),
                ));
            }
            if ($type !== null && $type !== BulkUpdateType::CASE_WHEN) {
                throw new RepositoryException(sprintf(
                    'Bulk update with RETURNING only supports the CASE_WHEN strategy; got "%s".',
                    $type->value,
                ));
            }
            $this->singleTableBulkUpdate($table, $data, $conditions, $returning);
            return;
        }
        $type = $type ?? BulkUpdateType::AUTO;
        $qb = $this->em->createQueryBuilder();

        $keyField = $this->em->getEntityKeyField();

        $update = match ($type) {
            // Standard bulk update strategies
            BulkUpdateType::DERIVED_TABLE => $this->derivedTableUpdate($qb, $table, $data, $keyField),
            BulkUpdateType::ROW_CONSTRUCTOR => $this->rowConstructorUpdate($qb, $table, $data, $keyField),
            BulkUpdateType::TEMP_TABLE => $this->tempTableUpdate($qb, $table, $data, $conditions, $keyField),
            BulkUpdateType::PARAM_VALUES => $this->paramValuesUpdate($qb, $table, $data, $keyField),

            // Special strategies
            BulkUpdateType::UPSERT => $this->upsertUpdate($qb, $table, $data, $keyField),
            BulkUpdateType::AUTO => $this->autoUpdate($qb, $table, $data, $conditions, $keyField),

            // Backward compatibility (deprecated)
            BulkUpdateType::VALUES_CONSTRUCTOR => $this->rowConstructorUpdate($qb, $table, $data, $keyField),
        };

        $update->build();
        // $this->debugSql($qb);
    }

    /**
     * DERIVED TABLE with UNION ALL (Most compatible - MySQL, MariaDB, PostgreSQL).
     *
     * Builds: UPDATE table
     *         INNER JOIN (SELECT ? AS col UNION ALL SELECT ?) AS sub
     *         ON table.id = sub.id
     *         SET table.col = sub.col
     *
     * Best for: 2-1000 rows, different values per row, no WHERE conditions
     */
    protected function derivedTableUpdate(
        QueryBuilder $qb,
        null|string|Closure $table,
        mixed $data,
        string $keyField,
    ): SqlUpdateQueryBuilderInterface {
        return $qb->bulkUpdate($table, BulkUpdateType::DERIVED_TABLE)
            ->innerJoin($data)
            ->on($keyField, 'subquery.' . $keyField)
            ->set();
    }

    /**
     * ROW CONSTRUCTOR (MySQL 8.0.19+ only).
     *
     * Builds: UPDATE table
     *         INNER JOIN (VALUES ROW(?, ?), ROW(?, ?)) AS sub(id, col)
     *         ON table.id = sub.id
     *         SET table.col = sub.col
     *
     * NOT compatible with MariaDB
     * Best for: Small to medium datasets on MySQL 8.0.19+
     */
    protected function rowConstructorUpdate(
        QueryBuilder $qb,
        null|string|Closure $table,
        mixed $data,
        string $keyField,
    ): SqlUpdateQueryBuilderInterface {
        return $qb->bulkUpdate($table, BulkUpdateType::ROW_CONSTRUCTOR)
            ->innerJoin($data)  // Uses VALUES ROW() syntax
            ->on($keyField, 'subquery.' . $keyField)
            ->set();
    }

    /**
     * PARAM VALUES (Universal fallback).
     *
     * Builds: UPDATE table
     *         INNER JOIN (VALUES (:p1, :p2), (:p3, :p4)) AS sub(id, col)
     *         ON table.id = sub.id
     *         SET table.col = sub.col
     *
     * Best for: When other strategies don't work
     */
    protected function paramValuesUpdate(
        QueryBuilder $qb,
        null|string|Closure $table,
        mixed $data,
        string $keyField,
    ): SqlUpdateQueryBuilderInterface {
        return $qb->bulkUpdate($table, BulkUpdateType::PARAM_VALUES)
            ->paramValues($data)  // Uses VALUES (:p1, :p2) syntax
            ->on($keyField, 'subquery.' . $keyField)
            ->set();
    }

    /**
     * TEMP TABLE (All databases).
     *
     * Creates temporary table, inserts data, joins, drops table
     *
     * Best for: 1000+ rows or when WHERE conditions needed
     */
    protected function tempTableUpdate(
        QueryBuilder $qb,
        null|string|Closure $table,
        mixed $data,
        array $conditions,
        string $keyField,
    ): SqlUpdateQueryBuilderInterface {
        $update = $qb->bulkUpdate($table, BulkUpdateType::TEMP_TABLE)
            ->createTempTable($data)  // Creates and populates temp table
            ->joinTempTable('temp_table', $keyField)
            ->set();

        if (!empty($conditions)) {
            $update->where($conditions);
        }

        return $update;
    }

    /**
     * UPSERT (INSERT ... ON DUPLICATE KEY UPDATE).
     *
     * Best for: Insert or update rows in one statement
     */
    protected function upsertUpdate(
        QueryBuilder $qb,
        null|string|Closure $table,
        mixed $data,
        string $keyField,
    ): SqlUpdateQueryBuilderInterface {
        return $qb->upsert($table)
            ->data($data)
            ->onConflict($keyField)
            ->doUpdate();
    }

    /**
     * AUTO: Smart selection based on conditions and data size.
     */
    protected function autoUpdate(
        QueryBuilder $qb,
        null|string|Closure $table,
        mixed $data,
        array $conditions,
        string $keyField,
    ): SqlUpdateQueryBuilderInterface {
        $rowCount = is_countable($data) ? count($data) : 0;

        // With WHERE conditions, must use TEMP TABLE
        if (!empty($conditions)) {
            return $this->tempTableUpdate($qb, $table, $data, $conditions, $keyField);
        }

        // Very large datasets: TEMP TABLE
        if ($rowCount > 5000) {
            return $this->tempTableUpdate($qb, $table, $data, $conditions, $keyField);
        }

        // Check if ROW CONSTRUCTOR is available (fastest)
        if ($this->isRowConstructorSupported()) {
            return $this->rowConstructorUpdate($qb, $table, $data, $keyField);
        }

        // Default: DERIVED TABLE (works everywhere)
        if ($rowCount <= 1000) {
            return $this->derivedTableUpdate($qb, $table, $data, $keyField);
        }

        // Fallback: TEMP TABLE for larger datasets
        return $this->tempTableUpdate($qb, $table, $data, $conditions, $keyField);
    }

    private function normalizeBatchRows(array $data, string $keyField): array
    {
        if (array_is_list($data)) {
            // List form: [['id'=>10, ...], ['id'=>11, ...]]
            foreach ($data as $row) {
                if (!is_array($row) || !isset($row[$keyField])) {
                    throw new RepositoryException(
                        "BATCH requires each row to carry its primary key field '{$keyField}'.",
                    );
                }
            }
            return $data;
        }

        // Keyed-by-id form: [10 => ['quantity'=>114, ...], 11 => [...]]
        $rows = [];
        foreach ($data as $id => $row) {
            if (!is_array($row)) {
                throw new RepositoryException('BATCH rows must be arrays.');
            }
            $row[$keyField] = $id;   // inject
            $rows[] = $row;
        }
        return $rows;
    }

    private function singleTableBulkUpdate(
        null|string|Closure $table,
        mixed $data,
        array $conditions,
        array $returning,
    ): void {
        if (!is_string($table) || $table === '') {
            throw new RepositoryException('Single-table bulk UPDATE requires an explicit table name.');
        }
        if (!is_array($data) || $data === []) {
            throw new RepositoryException('No data to save!');
        }

        $qb = $this->em->createQueryBuilder();
        $update = $qb->bulkUpdate($table, BulkUpdateType::CASE_WHEN)
                     ->set($data);

        if (!empty($conditions)) {
            $this->applyMixedConditions($update, $conditions);
        }

        if ($returning !== []) {
            $update->returning(true, $returning);
        }

        $update->build();
        // $this->debugSql($qb);
    }

    private function isRowConstructorSupported(): bool
    {
        // MariaDB doesn't support ROW constructor (any version).
        if ($this->isMariaDB()) {
            return false;
        }

        $driver = $this->em->getDriverName();

        if ($driver === 'mysql') {
            $version = $this->getCleanVersion($this->em->getServerVersion());
            return version_compare($version, '8.0.19', '>=');
        }

        return false;
    }

    private function isMariaDB(): bool
    {
        $versionString = $this->em->getServerVersion();
        return stripos($versionString, 'mariadb') !== false ||
               stripos($versionString, 'maria') !== false;
    }

    private function getCleanVersion(string $versionString): string
    {
        $cleanVersion = preg_replace('/[-\s].*$/', '', $versionString);
        $cleanVersion = preg_replace('/mariadb/i', '', $cleanVersion);
        return trim($cleanVersion);
    }

    private function isReturningSupported(): bool
    {
        if ($this->isMariaDB()) {
            return version_compare($this->getCleanVersion($this->em->getServerVersion()), '13.0.0', '>=');
        }

        $driver = $this->em->getDriverName();
        $version = $this->getCleanVersion($this->em->getServerVersion());

        return match ($driver) {
            'mysql' => false,   // MySQL never supports RETURNING on UPDATE
            'pgsql' => true,    // PostgreSQL supports it since 8.2
            'sqlite' => version_compare($version, '3.35.0', '>='),
            default => false,
        };
    }
}