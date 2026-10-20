<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

class ReserveInventoryListener implements EventListenerInterface
{
    public function __construct(
        private InventoryServiceInterface $inventoryService,
        private OrdersModel $orderModel,
        private OrderItemModel $orderItemModel,
        private LoggerInterface $logger,
    ) {
    }

    public function handle(EventInterface $event): ?object
    {
        $eventData = $event->getData();
        $orderId = $eventData->getEntityId();

        if ($orderId <= 0) {
            $this->logger->warning('ReserveInventoryListener: Invalid order ID', [
                'order_id' => $orderId,
            ]);
            return null;
        }

        // Get order
        $orderResult = $this->orderModel->find($orderId);
        if (!$orderResult->exists()) {
            $this->logger->warning('ReserveInventoryListener: Order not found', [
                'order_id' => $orderId,
            ]);
            return null;
        }

        /** @var Orders $order */
        $order = $orderResult->asClass();
        $orderStatus = $order->getOrderStatus();

        // ──────────────────────────────────────────────────────────
        // 2. Determine if we need to reserve or release
        // ──────────────────────────────────────────────────────────
        $operation = $eventData->getOperation() ?? 'insert';
        $formData = $eventData->getFormData() ?? [];
        $statusFromForm = $formData['order_status'] ?? null;

        // Case 1: New order (DRAFT) - Reserve stock
        if ($operation === 'insert' && $orderStatus === OrderStatus::DRAFT) {
            return $this->reserveStockForOrder($order);
        }

        // Case 2: Status changed to PENDING - Reserve stock (if not already)
        if ($operation === 'update' && $orderStatus === OrderStatus::PENDING) {
            return $this->reserveStockForOrder($order);
        }

        // Case 3: Status changed to PAID - Confirm reservations
        if ($operation === 'update' && $orderStatus === OrderStatus::PAID) {
            return $this->confirmReservationsForOrder($order);
        }

        // Case 4: Status changed to CANCELLED or FAILED - Release reservations
        if ($operation === 'update' && (
            $orderStatus === OrderStatus::CANCELLED ||
            $orderStatus === OrderStatus::FAILED
        )) {
            return $this->releaseReservationsForOrder($order, 'Order cancelled/failed');
        }

        // Case 5: Status changed from PAID to REFUNDED - Release inventory
        if ($operation === 'update' && $orderStatus === OrderStatus::REFUNDED) {
            return $this->releaseReservationsForOrder($order, 'Order refunded');
        }

        $this->logger->debug('ReserveInventoryListener: No action needed', [
            'order_id' => $orderId,
            'status' => $orderStatus->value,
            'operation' => $operation,
        ]);

        return null;
    }

    // ──────────────────────────────────────────────────────────
    // Private Methods
    // ──────────────────────────────────────────────────────────

    private function reserveStockForOrder(Orders $order): ?object
    {
        $orderId = $order->getId();

        // Check if reservations already exist for this order
        $existingReservations = $this->inventoryService->getOrderReservations($orderId);
        if (!empty($existingReservations)) {
            $this->logger->debug('Reservations already exist for order', [
                'order_id' => $orderId,
                'count' => count($existingReservations),
            ]);
            return null;
        }

        // Get order items
        /** @var OrderItem[] $items */
        $items = $this->orderItemModel->all(['order_id' => $orderId])->asClass();

        if (empty($items)) {
            $this->logger->warning('No items found for order', [
                'order_id' => $orderId,
            ]);
            return null;
        }

        $reservations = [];
        $errors = [];

        foreach ($items as $item) {
            try {
                $result = $this->inventoryService->reserveStock(
                    productId: $item->getProductId(),
                    variantId: $item->getVariantId(),
                    quantity:  $item->getQuantity(),
                    orderId: $orderId,
                    warehouseId: null, // Uses default warehouse
                );

                if ($result->isSuccess()) {
                    $reservations[] = $result->reservation;

                    $this->logger->debug('Stock reserved for item', [
                        'order_id' => $orderId,
                        'product_id' => $item->getProductId(),
                        'variant_id' => $item->getVariantId(),
                        'quantity' => $item->getQuantity(),
                        'reservation_id' => $result->reservation?->getId(),
                    ]);
                } else {
                    $errors[] = [
                        'product_id' => $item->getProductId(),
                        'quantity' => $item->getQuantity(),
                        'error' => $result->errorMessage,
                    ];
                }
            } catch (Exception $e) {
                $errors[] = [
                    'product_id' => $item->getProductId(),
                    'error' => $e->getMessage(),
                ];

                $this->logger->error('Failed to reserve stock for item', [
                    'order_id' => $orderId,
                    'product_id' => $item->getProductId(),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // If there were errors, release all reservations and throw exception
        if (!empty($errors)) {
            // Release any successful reservations
            foreach ($reservations as $reservation) {
                if ($reservation !== null) {
                    $this->inventoryService->releaseReservation(
                        $reservation->getId()->toString(),
                        'Rollback due to reservation error',
                    );
                }
            }

            $this->logger->error('Failed to reserve all items for order', [
                'order_id' => $orderId,
                'errors' => $errors,
            ]);

            throw new RuntimeException(
                sprintf(
                    'Failed to reserve inventory for order %d: %s',
                    $orderId,
                    json_encode($errors),
                ),
            );
        }

        // Log success
        $this->logger->info('Stock reserved for order', [
            'order_id' => $orderId,
            'item_count' => count($items),
            'reservation_count' => count($reservations),
        ]);

        return (object) [
            'reservations' => $reservations,
            'count' => count($reservations),
        ];
    }

    private function confirmReservationsForOrder(Orders $order): ?object
    {
        $orderId = $order->getId();

        // Get existing reservations
        $reservations = $this->inventoryService->getOrderReservations($orderId);

        if (empty($reservations)) {
            $this->logger->warning('No reservations found to confirm', [
                'order_id' => $orderId,
            ]);
            return null;
        }

        $confirmed = [];
        $errors = [];

        foreach ($reservations as $reservation) {
            try {
                $result = $this->inventoryService->confirmReservation($reservation->getId());

                if ($result->isSuccess()) {
                    $confirmed[] = $reservation;

                    $this->logger->debug('Reservation confirmed', [
                        'order_id' => $orderId,
                        'reservation_id' => $reservation->getId(),
                        'product_id' => $reservation->getProductId(),
                    ]);
                } else {
                    $errors[] = [
                        'reservation_id' => $reservation->getId(),
                        'error' => $result->errorMessage,
                    ];
                }
            } catch (Exception $e) {
                $errors[] = [
                    'reservation_id' => $reservation->getId(),
                    'error' => $e->getMessage(),
                ];

                $this->logger->error('Failed to confirm reservation', [
                    'order_id' => $orderId,
                    'reservation_id' => $reservation->getId(),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (!empty($errors)) {
            $this->logger->error('Failed to confirm some reservations', [
                'order_id' => $orderId,
                'errors' => $errors,
                'confirmed_count' => count($confirmed),
                'failed_count' => count($errors),
            ]);

            // Don't throw - partial success is better than complete failure
            // But log the errors for investigation
        }

        $this->logger->info('Reservations confirmed for order', [
            'order_id' => $orderId,
            'confirmed' => count($confirmed),
            'failed' => count($errors),
        ]);

        return (object) [
            'confirmed' => $confirmed,
            'count' => count($confirmed),
            'errors' => $errors,
        ];
    }

    private function releaseReservationsForOrder(Orders $order, string $reason): ?object
    {
        $orderId = $order->getId();

        // Get existing reservations
        $reservations = $this->inventoryService->getOrderReservations($orderId);

        if (empty($reservations)) {
            $this->logger->debug('No reservations to release', [
                'order_id' => $orderId,
                'reason' => $reason,
            ]);
            return null;
        }

        $released = [];
        $errors = [];

        foreach ($reservations as $reservation) {
            // Skip already released or confirmed
            if ($reservation->isReleased()) {
                continue;
            }

            if ($reservation->isConfirmed()) {
                // If confirmed, we need to adjust stock instead of just releasing
                // This would require a different approach (return stock)
                $this->logger->warning('Cannot release confirmed reservation', [
                    'order_id' => $orderId,
                    'reservation_id' => $reservation->getId(),
                ]);
                continue;
            }

            try {
                $result = $this->inventoryService->releaseReservation(
                    $reservation->getId()->toString(),
                    $reason,
                );

                if ($result->isSuccess()) {
                    $released[] = $reservation;

                    $this->logger->debug('Reservation released', [
                        'order_id' => $orderId,
                        'reservation_id' => $reservation->getId(),
                        'reason' => $reason,
                    ]);
                } else {
                    $errors[] = [
                        'reservation_id' => $reservation->getId(),
                        'error' => $result->errorMessage,
                    ];
                }
            } catch (Exception $e) {
                $errors[] = [
                    'reservation_id' => $reservation->getId(),
                    'error' => $e->getMessage(),
                ];

                $this->logger->error('Failed to release reservation', [
                    'order_id' => $orderId,
                    'reservation_id' => $reservation->getId(),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->logger->info('Reservations released for order', [
            'order_id' => $orderId,
            'reason' => $reason,
            'released' => count($released),
            'failed' => count($errors),
        ]);

        return (object) [
            'released' => $released,
            'count' => count($released),
            'errors' => $errors,
        ];
    }
}