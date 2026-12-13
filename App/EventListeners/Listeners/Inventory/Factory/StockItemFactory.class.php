<?php

declare(strict_types=1);

final class StockItemFactory
{
    public function __construct(
        private readonly StockItemModel $itemsModel,
        private readonly ProductModel $productsModel,
        private readonly StockLotNumberGenerator $lotNumbers,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * Create the stock item(s) for a movement that brings stock IN.
     *
     * @return list<StockItem>
     */
    public function createFor(
        StockMovement $movement,
        int $eventId,
        int $warehouseId,
    ): array {
        $product = $this->productsModel->find($movement->getProductId())->asClass();

        if (!$product instanceof Product) {
            throw new RuntimeException(
                "Product #{$movement->getProductId()} not found for stock movement "
                . "#{$movement->getId()}.",
            );
        }

        if (!$product->getTrackingMode()->createsStockItems()) {
            return [];   // NONE mode: no stock_item rows, legacy ledger only
        }

        return $product->getTrackingMode() === StockTrackingMode::SERIAL
            ? $this->createSerialItems($movement, $eventId, $warehouseId)
            : $this->createLotItem($movement, $eventId, $warehouseId);
    }

    /**
     * Re-create a depleted item as a fresh RECEIVED row when its event is
     * cancelled. The restored lot traces back to the original event; the
     * cancellation itself is recorded on the lifecycle event, not here.
     *
     * $lotNumber must be supplied by the caller (via generateForRestore) —
     * the original lot number still exists on the depleted row and would
     * collide with uq_si_lot.
     */
    public function createRestored(
        StockItem $depleted,
        int $cancellationEventId,
        string $lotNumber,
    ): StockItem {
        $payload = [
            'product_id' => $depleted->getProductId(),
            'variant_id' => $depleted->getVariantId(),
            'warehouse_id' => $depleted->getWarehouseId(),
            'item_condition' => $depleted->getItemCondition(),
            'tracking_mode' => $depleted->getTrackingMode(),
            'lot_number' => $lotNumber,
            'serial_number' => $depleted->getSerialNumber(),
            'supplier_lot_ref' => $depleted->getSupplierLotRef(),
            'lifecycle_status' => StockLifecycleStatus::RECEIVED,
            'quantity' => $depleted->getQuantity(),
            'source_movement_id' => $depleted->getSourceMovementId(),
            'source_event_id' => $depleted->getSourceEventId(),  // original event
            'restored_from_item_id' => $depleted->getId(),
            'received_at' => $this->clock->now(),
            'unit_cost' => $depleted->getUnitCost(),
        ];

        return $this->getSavedItem($this->itemsModel->save($payload));
    }

    private function getSavedItem(QueryResult $save): StockItem
    {
        $id = (int) $save->getLastInsertId();
        if ($id <= 0) {
            throw new RuntimeException('StockItem insert returned no id.');
        }

        $item = $this->itemsModel->find($id)->asClass();
        if (!$item instanceof StockItem) {
            throw new RuntimeException("StockItem #{$id} could not be re-hydrated.");
        }

        return $item;
    }

    /**
     * @return list<StockItem>
     */
    private function createLotItem(
        StockMovement $movement,
        int $eventId,
        int $warehouseId,
    ): array {
        $payload = [
            'product_id' => $movement->getProductId(),
            'variant_id' => $movement->getVariantId(),
            'warehouse_id' => $warehouseId,
            'item_condition' => $movement->getItemCondition(),
            'tracking_mode' => StockTrackingMode::LOT,
            'lot_number' => $this->lotNumbers->generateForMovement($movement),
            'serial_number' => null,
            'supplier_lot_ref' => $movement->getSupplierLotRef(),
            'lifecycle_status' => StockLifecycleStatus::RECEIVED,
            'quantity' => $movement->getQuantity(),
            'source_movement_id' => $movement->getId(),
            'source_event_id' => $eventId,
            'received_at' => $this->clock->now(),
            'unit_cost' => $movement->getUnitCost(),
        ];

        return [$this->getSavedItem($this->itemsModel->save($payload))];
    }

    /**
     * @return list<StockItem>
     */
    private function createSerialItems(
        StockMovement $movement,
        int $eventId,
        int $warehouseId,
    ): array {
        $serials = $this->extractSerials($movement);
        if (count($serials) !== $movement->getQuantity()) {
            throw new RuntimeException(
                "Serial count mismatch for movement #{$movement->getId()}: "
                . "expected {$movement->getQuantity()}, got " . count($serials) . '.',
            );
        }

        $baseLotNumber = $this->lotNumbers->generateForMovement($movement);

        $payloads = [];
        foreach ($serials as $serial) {
            $payloads[] = [
                'product_id' => $movement->getProductId(),
                'variant_id' => $movement->getVariantId(),
                'warehouse_id' => $warehouseId,
                'item_condition' => $movement->getItemCondition(),
                'tracking_mode' => StockTrackingMode::SERIAL,
                'lot_number' => $baseLotNumber,
                'serial_number' => $serial,
                'supplier_lot_ref' => $movement->getSupplierLotRef(),
                'lifecycle_status' => StockLifecycleStatus::RECEIVED,
                'quantity' => 1,
                'source_movement_id' => $movement->getId(),
                'source_event_id' => $eventId,
                'received_at' => $this->clock->now(),
                'unit_cost' => $movement->getUnitCost(),
            ];
        }

        $this->itemsModel->save($payloads);

        return $this->itemsModel->findAllBySourceMovement($movement->getId());
    }

    /**
     * @return list<string>
     */
    private function extractSerials(StockMovement $movement): array
    {
        $raw = $movement->getMetadata()['serial_numbers'] ?? [];
        if (!is_array($raw)) {
            return [];
        }
        return array_values(array_filter(
            $raw,
            static fn (mixed $s): bool => is_string($s) && $s !== '',
        ));
    }
}