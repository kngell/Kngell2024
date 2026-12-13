<?php

declare(strict_types=1);
final class BatchResult
{
    /**
     * @param array<array-key, BatchRowResult> $rows
     */
    public function __construct(
        private readonly array $rows,
    ) {
    }

    public function asArray(): array
    {
        $combined = [];
        foreach ($this->rows as $row) {
            if ($row->queryResult === null || $row->queryResult->wasSkipped()) {
                continue;
            }
            if (!$row->queryResult->hasResultSet()) {
                continue;
            }
            foreach ($row->queryResult->asArray() as $item) {
                $combined[] = $item;
            }
        }
        return $combined;
    }

    public function asClass(?string $entityClass = null): array
    {
        $combined = [];
        foreach ($this->rows as $row) {
            if ($row->queryResult === null || $row->queryResult->wasSkipped()) {
                continue;
            }
            if (!$row->queryResult->hasResultSet()) {
                continue;
            }
            $result = $row->queryResult->asClass($entityClass);
            if (is_array($result)) {
                foreach ($result as $item) {
                    $combined[] = $item;
                }
            } elseif ($result !== null) {
                $combined[] = $result;
            }
        }
        return $combined;
    }

    /** @return array<array-key, BatchRowResult> */
    public function getRows(): array
    {
        return $this->rows;
    }

    public function getRow(int|string $key): ?BatchRowResult
    {
        return $this->rows[$key] ?? null;
    }

    public function insertedCount(): int
    {
        return $this->countByStatus('inserted');
    }

    public function updatedCount(): int
    {
        return $this->countByStatus('updated');
    }

    public function skippedCount(): int
    {
        return $this->countByStatus('skipped');
    }

    public function failedCount(): int
    {
        return $this->countByStatus('failed');
    }

    /** @return array<array-key, BatchRowResult> */
    public function getFailedRows(): array
    {
        return array_filter(
            $this->rows,
            static fn (BatchRowResult $r) => $r->status === 'failed',
        );
    }

    /** @return array<array-key, BatchRowResult> */
    public function getSkippedRows(): array
    {
        return array_filter(
            $this->rows,
            static fn (BatchRowResult $r) => $r->status === 'skipped',
        );
    }

    public function isFullySuccessful(): bool
    {
        return $this->failedCount() === 0;
    }

    public function getTotalRows(): int
    {
        return count($this->rows);
    }

    private function countByStatus(string $status): int
    {
        $count = 0;
        foreach ($this->rows as $row) {
            if ($row->status === $status) {
                $count++;
            }
        }
        return $count;
    }
}