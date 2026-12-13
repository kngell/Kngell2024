<?php

declare(strict_types=1);

use Brick\Money\Money;

final class StockCostCalculator
{
    public function unitCostDisplay(StockMovementShow $movement): string
    {
        $cost = $movement->getUnitCost();
        if ($cost === null) {
            return '—';
        }

        return (string) $movement->getPresenterFactory()->displayValue(
            $cost,
            $movement->getProperty('unit_cost'),
        );
    }

    public function lineTotalDisplay(StockMovementShow $movement): string
    {
        $total = $this->lineTotal($movement);
        if ($total === null) {
            return '—';
        }

        return $movement->getPresenterFactory()->displayValue($total);
    }

    public function lineTotal(StockMovementShow $movement): ?Money
    {
        $unitCost = $movement->getUnitCost();
        if ($unitCost === null) {
            return null;
        }

        return $unitCost->multipliedBy(abs($movement->getQuantity()));
    }
}