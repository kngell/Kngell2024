<?php

declare(strict_types=1);

trait QueryBatchResultTrat
{
    private ?BatchResult $batchResult = null;

    public function setBatchResult(?BatchResult $batchResult): self
    {
        $this->batchResult = $batchResult;
        return $this;
    }

    public function getBatchResult(): ?BatchResult
    {
        return $this->batchResult;
    }

    public function hasBatchResult(): bool
    {
        return $this->batchResult !== null;
    }
}