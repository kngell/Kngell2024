<?php

declare(strict_types=1);

final class StockEventFormFactoryRegistry
{
    /**
     * @var array<string, class-string<AbstractStockEventFormConfigFactory>>
     */
    private const array FACTORY_MAP = [
        StockEventType::RECEIPT->value => StockReceiptFormConfigFactory::class,
        // StockEventType::SALE->value     => StockSaleFormConfigFactory::class,
        // StockEventType::TRANSFER->value => StockTransferFormConfigFactory::class,
        // StockEventType::RETURN->value   => StockReturnFormConfigFactory::class,
        // StockEventType::WRITE_OFF->value=> StockWriteOffFormConfigFactory::class,
        // StockEventType::CYCLE_COUNT->value => StockCycleCountFormConfigFactory::class,
        // StockEventType::ADJUSTMENT->value  => StockAdjustmentFormConfigFactory::class,
    ];

    /**
     * @return class-string<AbstractStockEventFormConfigFactory>
     */
    public function forType(StockEventType $type): string
    {
        return self::FACTORY_MAP[$type->value]
            ?? throw new StockEventNotFoundException(
                "No form factory configured for event type: {$type->value}",
            );
    }

    public function hasType(StockEventType $type): bool
    {
        return isset(self::FACTORY_MAP[$type->value]);
    }

    /** @return string[] */
    public function registeredTypes(): array
    {
        return array_keys(self::FACTORY_MAP);
    }
}