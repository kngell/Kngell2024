<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

final class OrderService implements OrderServiceInterface
{
    public function __construct(
        private DataPersistenceServiceInterface $persistence,
        // Business services (pure logic)
        private OrderCreationService $creation,
        private OrderStatusManager $status,
        private OrderQueryService $query,  // Read operations
        private NavigationHistoryService $navHistory,
        private LoggerInterface $logger,
    ) {
    }

    public function createFromCart(Request $request, UserContext $user): SaveResult
    {
        try {
            $this->creation->validateCart();

            $existingOrderId = $this->creation->getExistingDraftId();
            if ($existingOrderId !== null) {
                $order = $this->query->findById($existingOrderId);
                if ($order !== null && $order->getOrderStatus() === OrderStatus::DRAFT) {
                    return SaveResult::success(
                        entityName: Orders::class,
                        entityId: $order->getId(),
                        operationType: 'update',
                        anythingChanged: false,
                        wasSkipped: true,
                        message: 'Existing draft order reused',
                        redirectUrl: '/checkout',
                        extraData: ['order_id' => $order->getId()],
                    );
                }
                $this->creation->clearDraftSession();
            }

            // Build fresh order data from the cart.
            $model = $this->persistence->getModel();
            $orderData = $this->creation->buildOrderDataFromCart($request, $user, $model);

            // Persist via the save workflow.
            $result = $this->persistence->save($request, $orderData, Orders::class);

            if ($result->isSuccess()) {
                $this->creation->storeOrderIdInSession($result->entityId);
                $this->logger->info('Order created from cart', [
                    'order_id' => $result->entityId,
                    'user_id' => $user->getUserId(),
                ]);
            }

            return $result;
        } catch (OrdersBusinessException $e) {
            return SaveResult::validationError(
                entityName: Orders::class,
                errors: ['business' => $e->getMessage()],
                redirectUrl: '/cart',
            );
        } catch (Exception $e) {
            $this->logger->error('Order creation failed', [
                'error' => $e->getMessage(),
                'user_id' => $user->getUserId(),
            ]);

            return SaveResult::databaseError(
                entityName: Orders::class,
                redirectUrl: '/cart',
                exception: $e,
            );
        }
    }

    public function changeStatus(Request $request, int $orderId, OrderStatus $newStatus): SaveResult
    {
        try {
            $order = $this->query->findById($orderId);
            if ($order === null) {
                return SaveResult::validationError(
                    entityName: Orders::class,
                    errors: ['order' => 'Order not found'],
                    redirectUrl: $this->navHistory->getRedirectUrl(),
                );
            }

            $updateData = $this->status->buildStatusUpdateData($order, $newStatus);

            $result = $this->persistence->save($request, $updateData, Orders::class);

            if ($result->isSuccess()) {
                $this->logger->info('Order status changed', [
                    'order_id' => $orderId,
                    'from' => $order->getOrderStatus()->value,
                    'to' => $newStatus->value,
                ]);
            }

            return $result;
        } catch (OrdersBusinessException $e) {
            return SaveResult::validationError(
                entityName: Orders::class,
                errors: ['status' => $e->getMessage()],
                redirectUrl: $this->navHistory->getRedirectUrl(),
            );
        } catch (Exception $e) {
            $this->logger->error('Status change failed', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return SaveResult::databaseError(
                entityName: Orders::class,
                redirectUrl: $this->navHistory->getRedirectUrl(),
                exception: $e,
            );
        }
    }

    public function cancelOrder(Request $request, int $orderId): SaveResult
    {
        try {
            $order = $this->query->findById($orderId);
            if ($order === null) {
                return SaveResult::validationError(
                    entityName: Orders::class,
                    errors: ['order' => 'Order not found'],
                    redirectUrl: $this->navHistory->getRedirectUrl(),
                );
            }

            $updateData = $this->status->buildStatusUpdateData($order, OrderStatus::CANCELLED);

            $result = $this->persistence->save($request, $updateData, Orders::class);

            if ($result->isSuccess()) {
                $this->logger->info('Order cancelled', [
                    'order_id' => $orderId,
                ]);
            }

            return $result;
        } catch (OrdersBusinessException $e) {
            return SaveResult::validationError(
                entityName: Orders::class,
                errors: ['status' => $e->getMessage()],
                redirectUrl: $this->navHistory->getRedirectUrl(),
            );
        } catch (Exception $e) {
            $this->logger->error('Cancellation failed', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return SaveResult::databaseError(
                entityName: Orders::class,
                redirectUrl: $this->navHistory->getRedirectUrl(),
                exception: $e,
            );
        }
    }

    public function canTransition(Orders $order, OrderStatus $newStatus): bool
    {
        return $this->status->canTransition($order, $newStatus);
    }

    public function getValidTransitions(Orders $order): array
    {
        return $this->status->getValidTransitions($order);
    }

    public function deleteOrder(int $orderId, string $deleteOption = 'soft'): DeleteResult
    {
        try {
            $result = $this->persistence->delete($orderId, $deleteOption);

            if ($result->isSuccess()) {
                $this->logger->info('Order deleted', [
                    'order_id' => $orderId,
                    'delete_option' => $deleteOption,
                ]);
            }

            return $result;
        } catch (OrdersBusinessException $e) {
            return DeleteResult::failure(
                errorMessage: $e->getMessage(),
                errorDetails: ['code' => 400],
            );
        } catch (Exception $e) {
            $this->logger->error('Deletion failed', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return DeleteResult::failure(
                errorMessage: 'Database error occurred',
                errorDetails: ['code' => 500],
            );
        }
    }

    public function archiveOrder(int $orderId): DeleteResult
    {
        return $this->deleteOrder($orderId, 'soft');
    }

    public function permanentlyDeleteOrder(int $orderId): DeleteResult
    {
        return $this->deleteOrder($orderId, 'permanent');
    }

    public function getOrder(int $orderId): ?Orders
    {
        return $this->query->findById($orderId);
    }

    public function getOrderByNumber(string $orderNumber): ?Orders
    {
        return $this->query->findByNumber($orderNumber);
    }

    public function getOrderHistory(int $orderId): array
    {
        return $this->query->getOrderHistory($orderId);
    }

    public function findByUser(int $userId, array $options = []): array
    {
        return $this->query->findByUser($userId, $options);
    }
}