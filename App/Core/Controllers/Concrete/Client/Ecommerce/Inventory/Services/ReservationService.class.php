<?php

declare(strict_types=1);

final class ReservationService
{
    public function __construct(
        private InventoryPersistenceService $persistence,
        private LoggerInterface $logger,
    ) {
    }

    public function createReservation(StockLevel $stockLevel, int $quantity, int $orderId, int $warehouseId): ?InventoryReservation
    {
        $reservationData = [
            'id' => $this->generateReservationId(),
            'order_id' => $orderId,
            'product_id' => $stockLevel->getProductId(),
            'variant_id' => $stockLevel->getVariantId(),
            'warehouse_id' => $warehouseId,
            'stock_level_id' => $stockLevel->getId(),
            'quantity' => $quantity,
            'status' => 'pending',
            'expires_at' => (new DateTime('+2 hours'))->format('Y-m-d H:i:s'),
            'metadata' => json_encode([
                'created_by' => 'system',
                'source' => 'order_creation',
            ]),
        ];

        $result = $this->persistence->saveReservation($reservationData);

        if (!$result->isSuccess()) {
            $this->logger->error('Failed to create reservation', [
                'error' => $result->message,
                'stock_level_id' => $stockLevel->getId(),
            ]);
            return null;
        }

        return $this->getReservation($reservationData['id']);
    }

    public function getReservation(string $reservationId): ?InventoryReservation
    {
        return $this->persistence->findReservation($reservationId);
    }

    public function confirmReservation(InventoryReservation $reservation): void
    {
        $reservation->setStatus('confirmed');
        $reservation->setConfirmedAt(new DateTimeImmutable());

        $this->persistence->saveReservation($reservation->toArray());
    }

    public function releaseReservation(InventoryReservation $reservation, string $reason): void
    {
        $reservation->setStatus('released');
        $reservation->setReleasedAt(new DateTimeImmutable());
        $reservation->setMetadata(array_merge(
            $reservation->getMetadata() ?? [],
            ['release_reason' => $reason],
        ));

        $this->persistence->saveReservation($reservation->toArray());
    }

    public function getExpiredReservations(): array
    {
        return $this->persistence->findExpiredReservations();
    }

    private function generateReservationId(): string
    {
        return 'res_' . bin2hex(random_bytes(16));
    }
}