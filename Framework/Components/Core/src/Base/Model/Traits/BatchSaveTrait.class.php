<?php

declare(strict_types=1);

trait BatchSaveTrait
{
    /**
     * Execute a batch save row-by-row, with per-row reporting.
     *
     * Unlike save(), which fires bulk statements and returns aggregated
     * per-operation results, batchSave() gives you one BatchRowResult per
     * input row so you know exactly what happened to each.
     *
     * Designed for very large batches:
     *   - Each row's save() runs independently.
     *   - Commits every $chunkSize rows (default 100). A mid-batch failure
     *     rolls back at most $chunkSize rows; subsequent chunks continue.
     *   - Pre-DB failures (validation, payload) are isolated to that row.
     *   - DB-level failures roll back the current chunk (its rows are marked
     *     failed) and the loop continues from the next chunk.
     *
     * @param array<array-key, mixed> $data      Rows to save
     * @param array<string, mixed>    $params    Outer params (returning, conditions)
     * @param int                     $chunkSize Rows per transaction (0 = one tx for all)
     *
     * @return QueryResult QueryResult with a BatchResult attached, accessible
     *                     via ->getBatchResult()
     */
    public function batchSave(
        null|array|Entity $data = null,
        array $params = [],
        int $chunkSize = 100,
    ): QueryResult {
        if ($data === []) {
            return $this->buildBatchQueryResult(
                new BatchResult([]),
                ['inserted' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0],
            );
        }

        $outerPayload = $this->utils->prepareSave($data, $this->entity, $params)[0];
        $rawRows = $outerPayload->getRawData();
        $conditions = $outerPayload->getConditions();
        $returning = $outerPayload->getReturning();

        $rowParams = [];
        if ($conditions !== []) {
            $rowParams['conditions'] = $conditions;
        }
        if ($returning !== []) {
            $rowParams['returning'] = $returning;
        }

        /** @var array<array-key, BatchRowResult> $rows */
        $rows = [];
        $counts = ['inserted' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0];

        $chunkSize = max(0, $chunkSize);
        $chunk = [];

        foreach ($rawRows as $index => $rowData) {
            $chunk[] = ['index' => $index, 'data' => $rowData];

            if ($chunkSize > 0 && count($chunk) >= $chunkSize) {
                $this->flushBatchChunk($chunk, $rowParams, $rows, $counts);
                $chunk = [];
            }
        }

        // Flush the final partial chunk (or the entire batch when chunkSize === 0).
        if ($chunk !== []) {
            $this->flushBatchChunk($chunk, $rowParams, $rows, $counts);
        }

        // Preserve input ordering in the returned rows — the chunked execution
        // may have inserted rows in chunk order, but callers expect input order.
        $orderedRows = [];
        foreach ($rawRows as $index => $_) {
            if (isset($rows[$index])) {
                $orderedRows[$index] = $rows[$index];
            }
        }

        return $this->buildBatchQueryResult(new BatchResult($orderedRows), $counts);
    }

    /**
     * Execute one row's save(). Catches pre-DB failures so they don't poison
     * the chunk's transaction; lets PDO errors propagate so the chunk rolls
     * back and subsequent chunks start fresh.
     *
     * @param array<string, mixed> $rowParams
     */
    private function executeBatchRow(
        int|string $index,
        mixed $rowData,
        array $rowParams,
    ): BatchRowResult {
        try {
            $rowResult = $this->save($rowData, $rowParams);
            return $this->classifyRowResult($index, $rowResult);
        } catch (DataAccessLayerException $e) {
            // Pre-DB failure (validation, payload) — safe to continue in the
            // current chunk without poisoning the transaction.
            return new BatchRowResult(
                key: $index,
                status: 'failed',
                reason: $e->getMessage(),
                error: $e,
            );
        }
    }

    /**
     * Execute a chunk of rows inside a single transaction.
     *
     * @param array<int, array{index: int|string, data: mixed}> $chunk
     * @param array<string, mixed>                              $rowParams
     * @param array<array-key, BatchRowResult>                  $rows
     * @param array{inserted:int, updated:int, skipped:int, failed:int} $counts
     */
    private function flushBatchChunk(
        array $chunk,
        array $rowParams,
        array &$rows,
        array &$counts,
    ): void {
        $processed = [];
        $this->em->beginTransaction();
        try {
            foreach ($chunk as $item) {
                $processed[$item['index']] = $this->executeBatchRow(
                    $item['index'],
                    $item['data'],
                    $rowParams,
                );
            }
            $this->em->commit();

            foreach ($processed as $key => $outcome) {
                $rows[$key] = $outcome;
                $counts[$outcome->status]++;
            }
        } catch (Throwable $e) {
            $this->em->rollback();

            // Rows that reached executeBatchRow() and returned a 'failed'
            // outcome were pre-DB failures (validation) — preserve them as-is.
            foreach ($processed as $key => $outcome) {
                if ($outcome->status === 'failed') {
                    $rows[$key] = $outcome;
                    $counts['failed']++;
                } else {
                    // The row's save() ran but the transaction rolled back.
                    $rows[$key] = new BatchRowResult(
                        key: $key,
                        status: 'failed',
                        reason: 'Chunk rolled back: ' . $e->getMessage(),
                        error: $e,
                    );
                    $counts['failed']++;
                }
            }

            // Rows that never reached executeBatchRow() (loop aborted early).
            $processedKeys = array_keys($processed);
            foreach ($chunk as $item) {
                $key = $item['index'];
                if (in_array($key, $processedKeys, true)) {
                    continue;
                }
                $rows[$key] = new BatchRowResult(
                    key: $key,
                    status: 'failed',
                    reason: 'Chunk rolled back before this row ran: ' . $e->getMessage(),
                    error: $e,
                );
                $counts['failed']++;
            }
        }
    }

    private function classifyRowResult(int|string $key, QueryResult $result): BatchRowResult
    {
        if ($result->wasSkipped()) {
            return new BatchRowResult(
                key: $key,
                status: 'skipped',
                reason: $result->getSkipReason(),
                queryResult: $result,   // ← preserve even skipped (asArray returns [])
            );
        }

        $operation = $result->getSqlOperation();
        $status = $operation === SqlStatement::INSERT ? 'inserted' : 'updated';

        $id = $result->getLastInsertId()
            ?: $result->getLastUpdateId()
            ?: null;

        return new BatchRowResult(
            key: $key,
            status: $status,
            id: is_numeric($id) ? (int) $id : $id,
            queryResult: $result,   // ← NEW
        );
    }

    /**
     * @param array{inserted:int, updated:int, skipped:int, failed:int} $counts
     */
    private function buildBatchQueryResult(BatchResult $batchResult, array $counts): QueryResult
    {
        $result = $this->em->getQueryResult();
        $result->setBatchResult($batchResult);
        $result->markAsAggregate();

        $successful = $counts['inserted'] + $counts['updated'];
        $result->setRowCount($successful);

        if ($successful === 0) {
            $result->setSkipped(true, 'No rows were inserted or updated.');
        }

        // Report the dominant operation as the result's SQL operation, if any.
        $result->setSqlOperation(match (true) {
            $counts['inserted'] > 0 && $counts['updated'] === 0 => SqlStatement::INSERT,
            $counts['updated'] > 0 && $counts['inserted'] === 0 => SqlStatement::UPDATE,
            $counts['inserted'] > 0 && $counts['updated'] > 0 => SqlStatement::UPDATE,   // mixed → update wins
            default => null,
        });

        return $result;
    }
}