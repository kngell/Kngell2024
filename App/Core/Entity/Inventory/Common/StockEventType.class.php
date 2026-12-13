<?php

declare(strict_types=1);

enum StockEventType: string implements EntityVariantInterface
{
    public function value(): string
    {
        return $this->value;
    }

    public function addRoute(): string
    {
        return StockEventLinks::getAddUrlFor($this);
    }

    public function editRoute(int|string $id): string
    {
        return StockEventLinks::getEditUrlFor($this, $id);
    }

    public function listRoute(): string
    {
        return StockEventLinks::getListUrlFor($this);
    }

    public function saveRoute(): string
    {
        return StockEventLinks::getSaveUrlFor($this);
    }

    public function titleForNew(): string
    {
        return match ($this) {
            self::RECEIPT => 'New Stock Receipt',
            self::SALE => 'New Stock Sale',
            self::TRANSFER => 'New Stock Transfer',
            self::RETURN => 'New Stock Return',
            self::WRITE_OFF => 'New Write-Off',
            self::CYCLE_COUNT => 'New Cycle Count',
            self::ADJUSTMENT => 'New Stock Adjustment',
        };
    }

    public function titleForEdit(): string
    {
        return match ($this) {
            self::RECEIPT => 'Edit Stock Receipt',
            self::SALE => 'Edit Stock Sale',
            self::TRANSFER => 'Edit Stock Transfer',
            self::RETURN => 'Edit Stock Return',
            self::WRITE_OFF => 'Edit Write-Off',
            self::CYCLE_COUNT => 'Edit Cycle Count',
            self::ADJUSTMENT => 'Edit Stock Adjustment',
        };
    }

    public function getView(): string
    {
        return match ($this) {
            self::RECEIPT,
            self::SALE,
            self::TRANSFER,
            self::RETURN,
            self::WRITE_OFF,
            self::CYCLE_COUNT,
            self::ADJUSTMENT => '/main_form',
        };
    }

    public function toMovementType(): MovementType
    {
        return match ($this) {
            self::RECEIPT => MovementType::PURCHASE,
            self::RETURN => MovementType::RETURN,
            self::SALE => MovementType::SALE,
            self::WRITE_OFF => MovementType::WRITE_OFF,
            self::TRANSFER => MovementType::TRANSFER,
            self::CYCLE_COUNT,
            self::ADJUSTMENT => MovementType::ADJUSTMENT,
        };
    }

    public function subtypeTable(): string
    {
        return match ($this) {
            self::RECEIPT => 'stock_receipt',
            self::SALE => 'stock_sale',
            self::TRANSFER => 'stock_transfer',
            self::RETURN => 'stock_return',
            self::WRITE_OFF => 'stock_write_off',
            self::CYCLE_COUNT => 'stock_cycle_count',
            self::ADJUSTMENT => 'stock_adjustment',
        };
    }
    case RECEIPT = 'receipt';
    case SALE = 'sale';
    case TRANSFER = 'transfer';
    case RETURN = 'return';
    case WRITE_OFF = 'write_off';
    case CYCLE_COUNT = 'cycle_count';
    case ADJUSTMENT = 'adjustment';
}