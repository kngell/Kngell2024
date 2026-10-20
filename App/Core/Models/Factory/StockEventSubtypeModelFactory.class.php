<?php

declare(strict_types=1);

class StockEventSubtypeModelFactory
{
    public function __construct(
        protected EntityManagerInterface $em,
        protected EntityFactoryInterface $factory,
        private ModelContextInterface $context,
        private ModelUtilityInterface $utils,
    ) {
    }

    public function createForType(StockEventType $type): Model
    {
        return match ($type) {
            StockEventType::RECEIPT => new StockReceiptModel(
                $this->em,
                $this->factory,
                $this->context,
                $this->utils,
            ),
            // StockEventType::SALE => new StockSaleModel(...),
            // ...
        };
    }
}