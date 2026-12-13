<?php

declare(strict_types=1);

/**
 * The auditable reason a stock item left inventory (transitioned to DEPLETED).
 *
 * Stored on stock_item.depleted_reason (VARCHAR) as ->value; passed around
 * the codebase as the enum. Never free-form text — the set is closed.
 */
enum StockDepletionReason: string
{
    public function getLabel(): string
    {
        return match ($this) {
            self::SALE => 'Sale',
            self::WRITE_OFF => 'Write-off',
            self::TRANSFER => 'Transfer',
            self::ADJUSTMENT => 'Adjustment',
            self::EVENT_CANCELLED => 'Event cancelled',
            self::DISPOSAL => 'Disposal',
        };
    }
    case SALE = 'sale';
    case WRITE_OFF = 'write_off';
    case TRANSFER = 'transfer';
    case ADJUSTMENT = 'adjustment';
    case EVENT_CANCELLED = 'event_cancelled';
    case DISPOSAL = 'disposal';
}