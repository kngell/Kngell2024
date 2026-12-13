<?php

declare(strict_types=1);

enum StockTrackingMode: string
{
    public function createsStockItems(): bool
    {
        return $this !== self::NONE;
    }
    case NONE = 'none';    // no per-unit tracking (legacy path, no stock_item rows)
    case LOT = 'lot';     // one row per batch
    case SERIAL = 'serial';  // one row per unit
}