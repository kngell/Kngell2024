<?php

declare(strict_types=1);

enum StockReferenceType: string
{
    use EnumOptionsTrait;

    // ─── Mapping ─────────────────────────────────────────────

    public function toEventType(): StockEventType
    {
        return match ($this) {
            self::PURCHASE_ORDER, self::SUPPLIER_RETURN, self::SUPPLIER_CREDIT,
            self::API_SYNC, self::CSV_IMPORT
                => StockEventType::RECEIPT,

            self::RETURN, self::RMA, self::EXCHANGE
                => StockEventType::RETURN,

            self::ORDER, self::SHOPIFY_ORDER, self::AMAZON_ORDER
                => StockEventType::SALE,

            self::TRANSFER
                => StockEventType::TRANSFER,

            self::ADJUSTMENT, self::CYCLE_COUNT,
            self::PHYSICAL_INVENTORY, self::SYSTEM_AUTO
                => StockEventType::ADJUSTMENT,

            self::DAMAGE, self::THEFT, self::WRITE_OFF
                => StockEventType::WRITE_OFF,

            self::OTHER
                => StockEventType::ADJUSTMENT,
        };
    }

    public function toMovementType(): MovementType
    {
        return match ($this) {
            self::PURCHASE_ORDER
                => MovementType::PURCHASE,

            self::SUPPLIER_RETURN, self::SUPPLIER_CREDIT,
            self::ADJUSTMENT, self::CYCLE_COUNT, self::PHYSICAL_INVENTORY,
            self::API_SYNC, self::CSV_IMPORT, self::SYSTEM_AUTO, self::OTHER
                => MovementType::ADJUSTMENT,

            self::ORDER, self::EXCHANGE,
            self::SHOPIFY_ORDER, self::AMAZON_ORDER
                => MovementType::SALE,

            self::RETURN, self::RMA
                => MovementType::RETURN,

            self::TRANSFER
                => MovementType::TRANSFER,

            self::DAMAGE, self::THEFT, self::WRITE_OFF
                => MovementType::WRITE_OFF,
        };
    }

    public function isValidForEvent(StockEventType $eventType): bool
    {
        return $this->toEventType() === $eventType;
    }

    public function isValidForMovement(MovementType $movementType): bool
    {
        return $this->toMovementType() === $movementType;
    }

    // ─── Grouping ────────────────────────────────────────────

    public function group(): string
    {
        return match ($this) {
            self::ORDER, self::RETURN, self::RMA, self::EXCHANGE
                => 'orders',

            self::PURCHASE_ORDER, self::SUPPLIER_RETURN, self::SUPPLIER_CREDIT
                => 'purchasing',

            self::TRANSFER, self::ADJUSTMENT, self::CYCLE_COUNT, self::PHYSICAL_INVENTORY
                => 'inventory',

            self::API_SYNC, self::CSV_IMPORT, self::SYSTEM_AUTO,
            self::SHOPIFY_ORDER, self::AMAZON_ORDER
                => 'system',

            self::DAMAGE, self::THEFT, self::WRITE_OFF, self::OTHER
                => 'other',
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::ORDER => 'Customer Order',
            self::RETURN => 'Customer Return',
            self::RMA => 'Return Authorization (RMA)',
            self::EXCHANGE => 'Exchange Order',
            self::PURCHASE_ORDER => 'Purchase Order',
            self::SUPPLIER_RETURN => 'Supplier Return',
            self::SUPPLIER_CREDIT => 'Supplier Credit Note',
            self::TRANSFER => 'Warehouse Transfer',
            self::ADJUSTMENT => 'Stock Adjustment',
            self::CYCLE_COUNT => 'Cycle Count',
            self::PHYSICAL_INVENTORY => 'Physical Inventory',
            self::API_SYNC => 'API Sync',
            self::CSV_IMPORT => 'CSV Import',
            self::SYSTEM_AUTO => 'System Auto-Adjustment',
            self::SHOPIFY_ORDER => 'Shopify Order',
            self::AMAZON_ORDER => 'Amazon Order',
            self::DAMAGE => 'Damage Report',
            self::THEFT => 'Theft/Loss',
            self::WRITE_OFF => 'Write Off',
            self::OTHER => 'Other',
        };
    }

    // ─── Options ─────────────────────────────────────────────

    /** @return string[] */
    public static function getAllValues(): array
    {
        return self::values();
    }

    /** @return array<string, array<string, string>> */
    public static function getGroupedOptions(): array
    {
        $groups = [
            'orders' => '📦 Orders',
            'purchasing' => '📋 Purchasing',
            'inventory' => '🏷️ Inventory Operations',
            'system' => '⚙️ System & Integrations',
            'other' => '📎 Other',
        ];

        $options = ['' => ''];

        foreach (self::cases() as $case) {
            $groupLabel = $groups[$case->group()] ?? 'Other';

            if (!isset($options[$groupLabel])) {
                $options[$groupLabel] = [];
            }

            $options[$groupLabel][$case->value] = $case->getLabel();
        }

        return $options;
    }

    /** @return array<int, self> */
    public static function getValidForMovement(MovementType $movementType): array
    {
        return array_filter(
            self::cases(),
            fn (self $case) => $case->toMovementType() === $movementType,
        );
    }

    // ─── Orders ──────────────────────────────────────────────
    case ORDER = 'order';
    case RETURN = 'return';
    case RMA = 'rma';
    case EXCHANGE = 'exchange';

    // ─── Purchasing ──────────────────────────────────────────
    case PURCHASE_ORDER = 'purchase_order';
    case SUPPLIER_RETURN = 'supplier_return';
    case SUPPLIER_CREDIT = 'supplier_credit';

    // ─── Inventory Operations ────────────────────────────────
    case TRANSFER = 'transfer';
    case ADJUSTMENT = 'adjustment';
    case CYCLE_COUNT = 'cycle_count';
    case PHYSICAL_INVENTORY = 'physical_inventory';

    // ─── System & Integrations ───────────────────────────────
    case API_SYNC = 'api_sync';
    case CSV_IMPORT = 'csv_import';
    case SYSTEM_AUTO = 'system_auto';
    case SHOPIFY_ORDER = 'shopify_order';
    case AMAZON_ORDER = 'amazon_order';

    // ─── Miscellaneous ───────────────────────────────────────
    case DAMAGE = 'damage';
    case THEFT = 'theft';
    case WRITE_OFF = 'write_off';
    case OTHER = 'other';
}