<?php

declare(strict_types=1);

final class OrderInventoryService
{
    public function __construct(
        private StockLevelModel $stockLevelModel,
        private InventoryReservationModel $reservationModel,
        private StockMovementModel $stockMovementModel,
        private OrderItemModel $orderItemModel,
        private LoggerInterface $logger,
    ) {
    }

    public function reserveItems(int $orderId): void
    {
        try {
            $items = $this->orderItemModel->all(['order_id' => $orderId]);

            if (!$items->exists()) {
                $this->logger->info('No items to reserve for order', ['order_id' => $orderId]);
                return;
            }

            foreach ($items->asArray() as $item) {
                // Find best warehouse for this product
                $stockLevel = $this->findBestWarehouseForProduct(
                    $item['product_id'],
                    $item['variant_id'] ?? null,
                    $item['quantity'],
                );

                if ($stockLevel === null) {
                    throw new OrdersBusinessException(
                        "Insufficient stock for product ID: {$item['product_id']}",
                    );
                }

                // Reserve
                $stockLevel->reserve($item['quantity']);
                $this->stockLevelModel->save($stockLevel);

                // Create reservation record
                $reservation = new InventoryReservation();
                $reservation->orderId = $orderId;
                $reservation->productId = $item['product_id'];
                $reservation->variantId = $item['variant_id'] ?? null;
                $reservation->warehouseId = $stockLevel->getWarehouseId();
                $reservation->quantity = $item['quantity'];
                $reservation->reason = 'Order reservation';
                $this->reservationModel->save($reservation);

                // Create stock movement
                $movement = StockMovement::createFromReservation(
                    $item['product_id'],
                    $item['variant_id'] ?? null,
                    $item['quantity'],
                    $stockLevel->getWarehouseId(),
                );
                $this->stockMovementModel->save($movement);
            }

            $this->logger->info('Inventory reserved for order', [
                'order_id' => $orderId,
                'items' => count($items),
            ]);
        } catch (Exception $e) {
            $this->logger->error('Failed to reserve inventory', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Release inventory when order is cancelled.
     */
    public function releaseItems(int $orderId): void
    {
        try {
            $reservations = $this->reservationModel->all([
                'order_id' => $orderId,
                'mouvement_status' => ['pending', 'confirmed'],
            ]);

            if (!$reservations->exists()) {
                return;
            }

            foreach ($reservations->asArray() as $reservation) {
                // Release stock
                $stockLevel = $this->stockLevelModel->one([
                    'product_id' => $reservation['product_id'],
                    'variant_id' => $reservation['variant_id'] ?? null,
                    'warehouse_id' => $reservation['warehouse_id'],
                ])->asClass();

                if ($stockLevel) {
                    $stockLevel->releaseReservation($reservation['quantity']);
                    $this->stockLevelModel->save($stockLevel);
                }

                // Update reservation
                $reservation->release();
                $this->reservationModel->save($reservation);

                // Create stock movement
                $movement = StockMovement::createFromRelease(
                    $reservation['product_id'],
                    $reservation['variant_id'] ?? null,
                    $reservation['quantity'],
                    $reservation['warehouse_id'],
                );
                $this->stockMovementModel->save($movement);
            }

            $this->logger->info('Inventory released for order', [
                'order_id' => $orderId,
            ]);
        } catch (Exception $e) {
            $this->logger->error('Failed to release inventory', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Deduct inventory when order is paid.
     */
    public function deductItems(int $orderId): void
    {
        try {
            $reservations = $this->reservationModel->all([
                'order_id' => $orderId,
                'mouvement_status' => 'confirmed',
            ]);

            if (!$reservations->exists()) {
                // If no confirmed reservations, try to create from order items
                $this->deductFromOrderItems($orderId);
                return;
            }

            foreach ($reservations->asArray() as $reservation) {
                $stockLevel = $this->stockLevelModel->one([
                    'product_id' => $reservation['product_id'],
                    'variant_id' => $reservation['variant_id'] ?? null,
                    'warehouse_id' => $reservation['warehouse_id'],
                ])->asClass();

                if ($stockLevel) {
                    $stockLevel->deduct($reservation['quantity']);
                    $this->stockLevelModel->save($stockLevel);
                }

                // Update reservation status
                $reservation->confirm();
                $this->reservationModel->save($reservation);

                // Create stock movement
                $movement = StockMovement::createFromDeduction(
                    $reservation['product_id'],
                    $reservation['variant_id'] ?? null,
                    $reservation['quantity'],
                    $reservation['warehouse_id'],
                );
                $this->stockMovementModel->save($movement);
            }

            $this->logger->info('Inventory deducted for order', [
                'order_id' => $orderId,
            ]);
        } catch (Exception $e) {
            $this->logger->error('Failed to deduct inventory', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    private function deductFromOrderItems(int $orderId): void
    {
        $items = $this->orderItemModel->all(['order_id' => $orderId]);

        foreach ($items->asArray() as $item) {
            $stockLevel = $this->findBestWarehouseForProduct(
                $item['product_id'],
                $item['variant_id'] ?? null,
                $item['quantity'],
            );

            if ($stockLevel === null) {
                throw new BusinessException(
                    "Insufficient stock for product ID: {$item['product_id']}",
                );
            }

            $stockLevel->deduct($item['quantity']);
            $this->stockLevelModel->save($stockLevel);
        }
    }

    private function findBestWarehouseForProduct(
        int $productId,
        ?int $variantId,
        int $requiredQuantity,
    ): ?StockLevel {
        // Get all stock levels for this product
        $query = [
            'product_id' => $productId,
            'stock_level_status' => ['in_stock', 'low_stock'],
        ];

        if ($variantId !== null) {
            $query['variant_id'] = $variantId;
        }

        $stockLevels = $this->stockLevelModel->all($query, [
            'order_by' => ['available_quantity' => 'DESC'],
        ]);

        foreach ($stockLevels->asArray() as $stockLevel) {
            if ($stockLevel->getAvailableQuantity() >= $requiredQuantity) {
                return $stockLevel;
            }
        }

        return null;
    }
}