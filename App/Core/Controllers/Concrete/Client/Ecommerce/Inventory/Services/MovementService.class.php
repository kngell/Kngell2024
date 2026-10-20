<?php

declare(strict_types=1);

final class MovementService
{
    public function __construct(
        private InventoryPersistenceService $persistence,
        private LoggerInterface $logger,
    ) {
    }

    public function logReservation(StockLevel $stockLevel, int $quantity, int $orderId, string $reservationId): void
    {
        $this->logMovement(
            stockLevel: $stockLevel,
            movementType: 'reservation',
            quantity: $quantity,
            previousQuantity: $stockLevel->getQuantity(),
            newQuantity: $stockLevel->getQuantity(),
            referenceId: (string) $orderId,
            referenceType: 'order',
            reason: 'Stock reserved for order',
            metadata: ['reservation_id' => $reservationId],
        );
    }

    public function logSale(StockLevel $stockLevel, int $quantity, int $orderId, string $reservationId): void
    {
        $this->logMovement(
            stockLevel: $stockLevel,
            movementType: 'sale',
            quantity: -$quantity,
            previousQuantity: $stockLevel->getQuantity() + $quantity,
            newQuantity: $stockLevel->getQuantity(),
            referenceId: (string) $orderId,
            referenceType: 'order',
            reason: 'Order confirmed - stock deducted',
            metadata: ['reservation_id' => $reservationId],
        );
    }

    public function logRelease(StockLevel $stockLevel, int $quantity, int $orderId, string $reservationId, string $reason): void
    {
        $this->logMovement(
            stockLevel: $stockLevel,
            movementType: 'release',
            quantity: $quantity,
            previousQuantity: $stockLevel->getQuantity(),
            newQuantity: $stockLevel->getQuantity(),
            referenceId: (string) $orderId,
            referenceType: 'order',
            reason: $reason,
            metadata: ['reservation_id' => $reservationId],
        );
    }

    public function logAdjustment(StockLevel $stockLevel, int $quantity, int $oldQuantity, int $newQuantity, string $reason, ?int $userId = null): void
    {
        $this->logMovement(
            stockLevel: $stockLevel,
            movementType: 'adjustment',
            quantity: $quantity,
            previousQuantity: $oldQuantity,
            newQuantity: $newQuantity,
            referenceId: null,
            referenceType: null,
            reason: $reason,
            metadata: ['user_id' => $userId],
        );
    }

    public function logMovement(
        StockLevel $stockLevel,
        string $movementType,
        int $quantity,
        int $previousQuantity,
        int $newQuantity,
        ?string $referenceId = null,
        ?string $referenceType = null,
        ?string $reason = null,
        ?array $metadata = null,
    ): void {
        $movementData = [
            'product_id' => $stockLevel->getProductId(),
            'variant_id' => $stockLevel->getVariantId(),
            'warehouse_id' => $stockLevel->getWarehouseId(),
            'movement_type' => $movementType,
            'quantity' => $quantity,
            'previous_quantity' => $previousQuantity,
            'new_quantity' => $newQuantity,
            'reference_id' => $referenceId,
            'reference_type' => $referenceType,
            'reason' => $reason,
            'metadata' => json_encode($metadata ?? []),
        ];

        $this->persistence->logMovement($movementData);
    }
}