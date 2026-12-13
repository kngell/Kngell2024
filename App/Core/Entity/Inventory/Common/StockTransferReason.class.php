<?php

declare(strict_types=1);

enum StockTransferReason: string
{
    case CUSTOMER_RETURN = 'customer_return';
    case INTERNAL_TRANSFER = 'internal_transfer';
    case SUPPLIER_RETURN = 'supplier_return';
    case DAMAGED_GOODS = 'damaged_goods';
    case INVENTORY_ADJUSTMENT = 'inventory_adjustment';
    case REBALANCING = 'rebalancing';
    case REPLENISHMENT = 'replenishment';
    case CUSTOMER_DEMAND = 'customer_demand';
    case OTHER = 'other';
}