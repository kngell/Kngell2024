<?php

declare(strict_types=1);
final class BatchRowResult
{
    public function __construct(
        public readonly int|string $key,
        public readonly string $status,          // 'inserted' | 'updated' | 'skipped' | 'failed'
        public readonly mixed $id = null,
        public readonly ?string $reason = null,
        public readonly ?Throwable $error = null,
        public readonly ?QueryResult $queryResult = null,
    ) {
    }

    public function wasSuccessful(): bool
    {
        return in_array($this->status, ['inserted', 'updated'], true);
    }

    public function wasSkipped(): bool
    {
        return $this->status === 'skipped';
    }

    public function wasFailed(): bool
    {
        return $this->status === 'failed';
    }
}