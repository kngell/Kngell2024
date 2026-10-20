<?php

declare(strict_types=1);

interface StockMovementSyncServiceInterface
{
    public function sync(StockMovementSyncContext $context): StockMovementsSyncedResult;
}