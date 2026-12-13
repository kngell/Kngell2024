<?php

declare(strict_types=1);

trait SubQueryResultTrait
{
    private array $subResults = [];

    public function addSubResult(string $key, QueryResult $result): self
    {
        $this->subResults[$key] = $result;
        return $this;
    }

    public function getSubResult(string $key): ?QueryResult
    {
        return $this->subResults[$key] ?? null;
    }

    public function getSubResultForUpdate(): ?QueryResult
    {
        return $this->subResults['update'] ?? null;
    }

    public function getSubResultForInsert(): ?QueryResult
    {
        return $this->subResults['insert'] ?? null;
    }

    public function getSubResults(): array
    {
        return $this->subResults;
    }

    public function hasSubResults(): bool
    {
        return $this->subResults !== [];
    }

    public function assertFormattable(string $method): void
    {
        if ($this->operation === 'sync' && $this->hasReturningSubResults()) {
            throw new QueryResultException(sprintf(
                '%s() is ambiguous for a mixed sync result with RETURNING sub-results; '
                . 'use getSubResult(\'insert\') or getSubResult(\'update\') instead.',
                $method,
            ));
        }
    }

    private function hasReturningSubResults(): bool
    {
        foreach ($this->subResults as $result) {
            if ($result->hasResultSet()) {
                return true;
            }
        }
        return false;
    }
}