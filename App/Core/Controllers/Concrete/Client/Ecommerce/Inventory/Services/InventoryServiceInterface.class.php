<?php

declare(strict_types=1);

interface InventoryServiceInterface
{
    /**
     * Check if product is available in stock.
     */
    public function isAvailable(int $productId, ?int $variantId, int $quantity, ?int $warehouseId = null): bool;

    /**
     * Get stock level for a product.
     */
    public function getStockLevel(int $productId, ?int $variantId, ?int $warehouseId = null): ?StockLevel;

    /**
     * Reserve stock for an order.
     */
    public function reserveStock(int $productId, ?int $variantId, int $quantity, int $orderId, ?int $warehouseId = null): ReservationResult;

    /**
     * Confirm a reservation (convert to actual stock deduction).
     */
    public function confirmReservation(string $reservationId): ReservationResult;

    /**
     * Release a reservation (return stock to available).
     */
    public function releaseReservation(string $reservationId, string $reason): ReservationResult;

    /**
     * Adjust stock manually.
     */
    public function adjustStock(int $productId, ?int $variantId, int $quantity, string $reason, ?int $userId = null): StockResult;

    /**
     * Get stock movements for a product.
     */
    public function getMovements(int $productId, ?int $variantId = null, array $options = []): array;

    /**
     * Get low stock products.
     */
    public function getLowStockProducts(int $threshold = 10): array;

    /**
     * Get reservations for an order.
     */
    public function getOrderReservations(int $orderId): array;

    /**
     * Release expired reservations.
     */
    public function releaseExpiredReservations(): int;
}