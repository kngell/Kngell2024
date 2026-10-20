<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

final class InventoryService implements InventoryServiceInterface
{
    public function __construct(
        private StockManagementService $stockManagement,
        private ReservationService $reservationService,
        private MovementService $movementService,
        private InventoryQueryService $query,
        private LoggerInterface $logger,
    ) {
    }

    public function isAvailable(int $productId, ?int $variantId, int $quantity, ?int $warehouseId = null): bool
    {
        return $this->stockManagement->isAvailable($productId, $variantId, $quantity, $warehouseId);
    }

    public function getStockLevel(int $productId, ?int $variantId, ?int $warehouseId = null): ?StockLevel
    {
        return $this->query->getStockLevel($productId, $variantId, $warehouseId);
    }

    public function reserveStock(int $productId, ?int $variantId, int $quantity, int $orderId, ?int $warehouseId = null): ReservationResult
    {
        try {
            // 1. Check availability
            if (!$this->stockManagement->isAvailable($productId, $variantId, $quantity, $warehouseId)) {
                return ReservationResult::failure(
                    errorMessage: sprintf(
                        'Insufficient stock for product %d%s',
                        $productId,
                        $variantId ? " (variant {$variantId})" : '',
                    ),
                    errorCode: 'INSUFFICIENT_STOCK',
                );
            }

            // 2. Get or create stock level
            $stockLevel = $this->query->getOrCreateStockLevel($productId, $variantId, $warehouseId);
            if ($stockLevel === null) {
                return ReservationResult::failure(
                    errorMessage: 'Could not find or create stock level',
                    errorCode: 'STOCK_LEVEL_ERROR',
                );
            }

            // 3. Create reservation
            $reservation = $this->reservationService->createReservation(
                $stockLevel,
                $quantity,
                $orderId,
                $warehouseId ?? $this->stockManagement->getDefaultWarehouseId(),
            );

            if (!$reservation) {
                return ReservationResult::failure(
                    errorMessage: 'Failed to create reservation',
                    errorCode: 'RESERVATION_FAILED',
                );
            }

            // 4. Update stock levels
            $this->stockManagement->reserveStock($stockLevel, $quantity);

            // 5. Log movement
            $this->movementService->logReservation(
                $stockLevel,
                $quantity,
                $orderId,
                $reservation->getId(),
            );

            $this->logger->info('Stock reserved', [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'order_id' => $orderId,
                'reservation_id' => $reservation->getId(),
            ]);

            return ReservationResult::success(
                reservation: $reservation,
                message: 'Stock reserved successfully',
            );
        } catch (StockException $e) {
            $this->logger->error('Reservation failed', [
                'product_id' => $productId,
                'error' => $e->getMessage(),
            ]);

            return ReservationResult::failure(
                errorMessage: $e->getMessage(),
                errorCode: $e->getCode(),
            );
        }
    }

    public function confirmReservation(string $reservationId): ReservationResult
    {
        try {
            $reservation = $this->reservationService->getReservation($reservationId);
            if ($reservation === null) {
                return ReservationResult::failure(
                    errorMessage: 'Reservation not found',
                    errorCode: 'RESERVATION_NOT_FOUND',
                );
            }

            if (!$reservation->isPending()) {
                return ReservationResult::failure(
                    errorMessage: sprintf('Reservation is not pending (status: %s)', $reservation->getStatus()),
                    errorCode: 'INVALID_RESERVATION_STATUS',
                );
            }

            // 1. Confirm reservation
            $this->reservationService->confirmReservation($reservation);

            // 2. Deduct stock
            $stockLevel = $this->query->getStockLevelById($reservation->getStockLevelId());
            $this->stockManagement->deductStock($stockLevel, $reservation->getQuantity());

            // 3. Log movement
            $this->movementService->logSale(
                $stockLevel,
                $reservation->getQuantity(),
                $reservation->getOrderId(),
                $reservationId,
            );

            $this->logger->info('Reservation confirmed', [
                'reservation_id' => $reservationId,
                'order_id' => $reservation->getOrderId(),
            ]);

            return ReservationResult::success(
                reservation: $reservation,
                message: 'Reservation confirmed successfully',
            );
        } catch (StockException $e) {
            $this->logger->error('Confirmation failed', [
                'reservation_id' => $reservationId,
                'error' => $e->getMessage(),
            ]);

            return ReservationResult::failure(
                errorMessage: $e->getMessage(),
                errorCode: $e->getCode(),
            );
        }
    }

    public function releaseReservation(string $reservationId, string $reason): ReservationResult
    {
        try {
            $reservation = $this->reservationService->getReservation($reservationId);
            if ($reservation === null) {
                return ReservationResult::failure(
                    errorMessage: 'Reservation not found',
                    errorCode: 'RESERVATION_NOT_FOUND',
                );
            }

            if ($reservation->isReleased()) {
                return ReservationResult::success(
                    reservation: $reservation,
                    message: 'Reservation already released',
                );
            }

            // 1. Release reservation
            $this->reservationService->releaseReservation($reservation, $reason);

            // 2. Return stock to available
            $stockLevel = $this->query->getStockLevelById($reservation->getStockLevelId());
            $this->stockManagement->releaseStock($stockLevel, $reservation->getQuantity());

            // 3. Log movement
            $this->movementService->logRelease(
                $stockLevel,
                $reservation->getQuantity(),
                $reservation->getOrderId(),
                $reservationId,
                $reason,
            );

            $this->logger->info('Reservation released', [
                'reservation_id' => $reservationId,
                'order_id' => $reservation->getOrderId(),
                'reason' => $reason,
            ]);

            return ReservationResult::success(
                reservation: $reservation,
                message: 'Reservation released successfully',
            );
        } catch (StockException $e) {
            $this->logger->error('Release failed', [
                'reservation_id' => $reservationId,
                'error' => $e->getMessage(),
            ]);

            return ReservationResult::failure(
                errorMessage: $e->getMessage(),
                errorCode: $e->getCode(),
            );
        }
    }

    public function adjustStock(int $productId, ?int $variantId, int $quantity, string $reason, ?int $userId = null): StockResult
    {
        try {
            $stockLevel = $this->query->getOrCreateStockLevel($productId, $variantId, null);
            if ($stockLevel === null) {
                return StockResult::failure(
                    errorMessage: 'Could not find or create stock level',
                    errorCode: 'STOCK_LEVEL_ERROR',
                );
            }

            $oldQuantity = $stockLevel->getQuantity();
            $newQuantity = $oldQuantity + $quantity;

            // Update stock
            $this->stockManagement->adjustStock($stockLevel, $quantity);

            // Log movement
            $this->movementService->logAdjustment(
                $stockLevel,
                $quantity,
                $oldQuantity,
                $newQuantity,
                $reason,
                $userId,
            );

            $this->logger->info('Stock adjusted', [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'new_quantity' => $newQuantity,
                'reason' => $reason,
                'user_id' => $userId,
            ]);

            return StockResult::success(
                stockLevel: $stockLevel,
                message: 'Stock adjusted successfully',
                data: [
                    'old_quantity' => $oldQuantity,
                    'new_quantity' => $newQuantity,
                    'change' => $quantity,
                ],
            );
        } catch (StockException $e) {
            $this->logger->error('Adjustment failed', [
                'product_id' => $productId,
                'error' => $e->getMessage(),
            ]);

            return StockResult::failure(
                errorMessage: $e->getMessage(),
                errorCode: $e->getCode(),
            );
        }
    }

    public function getMovements(int $productId, ?int $variantId = null, array $options = []): array
    {
        return $this->query->getMovements($productId, $variantId, $options);
    }

    public function getLowStockProducts(int $threshold = 10): array
    {
        return $this->query->getLowStockProducts($threshold);
    }

    public function getOrderReservations(int $orderId): array
    {
        return $this->query->getOrderReservations($orderId);
    }

    public function releaseExpiredReservations(): int
    {
        $expired = $this->reservationService->getExpiredReservations();
        $count = 0;

        foreach ($expired as $reservation) {
            $result = $this->releaseReservation(
                $reservation->getId(),
                'Expired - auto-release',
            );

            if ($result->isSuccess()) {
                $count++;
            }
        }

        $this->logger->info('Released expired reservations', ['count' => $count]);

        return $count;
    }
}