<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

final class OrderServiceOld
{
    use OrderNumberGeneratorTrait;

    private const array VALID_STATUS_TRANSITIONS = [
        OrderStatus::DRAFT->value => [
            OrderStatus::PENDING->value,
            OrderStatus::CANCELLED->value,
        ],
        OrderStatus::PENDING->value => [
            OrderStatus::PAID->value,
            OrderStatus::FAILED->value,
            OrderStatus::CANCELLED->value,
        ],
        OrderStatus::PAID->value => [
            OrderStatus::REFUNDED->value,
            OrderStatus::DISPUTED->value,
        ],
        OrderStatus::FAILED->value => [
            OrderStatus::PENDING->value,
            OrderStatus::CANCELLED->value,
        ],
        OrderStatus::REFUNDED->value => [],
        OrderStatus::DISPUTED->value => [
            OrderStatus::REFUNDED->value,
        ],
        OrderStatus::CANCELLED->value => [],
    ];

    public function __construct(
        // Save workflow dependencies
        private OrdersSaveService $ordersSaveService,
        private SaveWorflowService $saveWorkflow,  // ← Handles YAML validation automatically

        // Delete workflow dependencies
        private OrdersDeleteService $ordersDeleteService,
        private DeleteWorkflowService $deleteWorkflow,

        // Other dependencies
        private OrderStatusHistoryModel $historyModel,
        private UserCartItemService $cartService,
        private LoggerInterface $logger,
        private Session $session,
        private readonly NavigationHistoryService $navigationService,
        private OrdersDeleteValidator $deleteValidator,
    ) {
    }

    public function createOrderFromCart(Request $request, UserContext $user): SaveResult
    {
        try {
            $cartData = $this->cartService->getCartData();

            // Business logic validation (not data validation)
            if (empty($cartData->items)) {
                return SaveResult::validationError(
                    entityName: Orders::class,
                    errors: ['cart' => 'Cannot create order from empty cart'],
                    redirectUrl: '/cart',
                );
            }

            // Check for existing DRAFT order
            $existingOrderId = $this->session->get(GlobalKeys::ORDER_ID->value);
            if ($existingOrderId !== null) {
                $order = $this->getOrder($existingOrderId);
                if ($order === null) {
                    return SaveResult::validationError(
                        entityName: Orders::class,
                        errors: ['order' => 'Order not found'],
                        redirectUrl: '/cart',
                    );
                }

                if ($order->getOrderStatus() === OrderStatus::DRAFT) {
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
                $this->session->delete(GlobalKeys::ORDER_ID->value);
            }

            // Build order data
            $orderData = $this->buildOrderData($request, $user);

            $result = $this->saveWorkflow->handle(
                request: $request,
                saveService: $this->ordersSaveService,
                data: $orderData,
            );

            if (!$result->isSuccess()) {
                return $result;
            }

            // Store order ID in session
            $this->session->set(GlobalKeys::ORDER_ID->value, $result->entityId);

            $this->logger->info('Order created successfully via SaveWorkflow', [
                'order_id' => $result->entityId,
                'user_id' => $user->getUserId(),
            ]);

            return $result;
        } catch (Exception $e) {
            $this->logger->error('Failed to create order', [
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

    public function updateOrderStatus(Request $request, UserContext $user, int $orderId, OrderStatus $newStatus): SaveResult
    {
        try {
            $redirectUrl = $this->navigationService->getRedirectUrl();
            $order = $this->getOrder($orderId);

            if ($order === null) {
                return SaveResult::validationError(
                    entityName: Orders::class,
                    errors: ['order' => 'Order not found'],
                    redirectUrl: $redirectUrl,
                );
            }

            $oldStatus = $order->getOrderStatus();

            // Business logic validation (not data validation)
            if (!$this->canTransitionTo($order, $newStatus)) {
                return SaveResult::validationError(
                    entityName: Orders::class,
                    errors: [
                        'status' => sprintf(
                            'Cannot transition from %s to %s',
                            $oldStatus->value,
                            $newStatus->value,
                        ),
                    ],
                    redirectUrl: $redirectUrl,
                );
            }

            // Build update data - only what's needed
            $updateData = [
                'id' => $orderId,
                'status' => $newStatus->value,
            ];

            // Handle status-specific fields
            match ($newStatus) {
                OrderStatus::PAID => $updateData['paid_at'] = date('Y-m-d H:i:s'),
                OrderStatus::FAILED => $updateData['failed_at'] = date('Y-m-d H:i:s'),
                default => null,
            };

            return $this->saveWorkflow->handle(
                request: $request,
                saveService: $this->ordersSaveService,
                data: $updateData,
            );
        } catch (Exception $e) {
            $this->logger->error('Failed to update order status', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return SaveResult::databaseError(
                entityName: Orders::class,
                redirectUrl: $this->navigationService->getRedirectUrl(),
                exception: $e,
            );
        }
    }

    public function cancelOrder(Request $request, UserContext $user, int $orderId): SaveResult
    {
        $order = $this->getOrder($orderId);
        $redirectUrl = $this->navigationService->getRedirectUrl();

        if ($order === null) {
            return SaveResult::validationError(
                entityName: Orders::class,
                errors: ['order' => 'Order not found'],
                redirectUrl: $redirectUrl,
            );
        }

        // Business logic validation (not data validation)
        if ($order->getOrderStatus() === OrderStatus::CANCELLED) {
            return SaveResult::validationError(
                entityName: Orders::class,
                errors: ['status' => 'Order is already cancelled'],
                redirectUrl: $redirectUrl,
            );
        }

        if ($order->getOrderStatus() === OrderStatus::PAID) {
            return SaveResult::validationError(
                entityName: Orders::class,
                errors: ['status' => 'Paid orders cannot be cancelled directly. Please process refund first.'],
                redirectUrl: $redirectUrl,
            );
        }

        $data = [
            'id' => $orderId,
            'status' => OrderStatus::CANCELLED->value,
        ];

        // ✅ SaveWorkflow handles validation via YAML rules
        return $this->saveWorkflow->handle(
            request: $request,
            saveService: $this->ordersSaveService,
            data: $data,
        );
    }

    public function deleteOrder(int $orderId, string $deleteOption = 'soft'): DeleteResult
    {
        try {
            $validationResult = $this->deleteValidator->validate([
                'key' => 'id',
                'value' => $orderId,
            ]);

            if (!$validationResult->isValid()) {
                return DeleteResult::failure(
                    errorMessage: 'Cannot delete order',
                    errorDetails: [
                        'errors' => $validationResult->getErrors(),
                        'warnings' => $validationResult->getWarnings(),
                    ],
                );
            }

            // 2. Get the order record
            $order = $validationResult->getRecord();
            if (!$order instanceof Orders) {
                return DeleteResult::failure(
                    errorMessage: 'Order not found',
                    errorDetails: ['code' => 404],
                );
            }

            // 3. Use DeleteWorkflow
            $result = $this->deleteWorkflow->handle(
                deleteService: $this->ordersDeleteService,
                id: ['key' => 'id', 'value' => $orderId],
                deleteOption: $deleteOption,
                blockType: null,
            );

            if ($result->isSuccess()) {
                $this->logger->info('Order deleted successfully via DeleteWorkflow', [
                    'order_id' => $orderId,
                    'delete_option' => $deleteOption,
                    'order_number' => $order->getOrderNumber(),
                ]);
            }

            return $result;
        } catch (Exception $e) {
            $this->logger->error('Failed to delete order', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return DeleteResult::failure(
                errorMessage: 'Database error occurred',
                errorDetails: [
                    'code' => 500,
                    'exception' => $e->getMessage(),
                ],
            );
        }
    }

    public function getOrder(int $orderId): ?Orders
    {
        $model = $this->ordersSaveService->getModel();
        $result = $model->getById($orderId);

        if (!$result->exists()) {
            return null;
        }

        return $result->asClass();
    }

    public function getOrderByNumber(string $orderNumber): ?Orders
    {
        $model = $this->ordersSaveService->getModel();
        $result = $model->one(['order_number' => $orderNumber]);

        if (!$result->exists()) {
            return null;
        }

        return $result->asClass();
    }

    public function getOrderHistory(int $orderId): array
    {
        $result = $this->historyModel->all(
            ['order_id' => $orderId,
                'order by' => 'created_at ASC',
            ],
        );

        if (!$result->exists()) {
            return [];
        }

        return $result->asArray();
    }

    public function canTransitionTo(Orders $order, OrderStatus $newStatus): bool
    {
        $currentStatus = $order->getOrderStatus()->value;

        if (!isset(self::VALID_STATUS_TRANSITIONS[$currentStatus])) {
            return false;
        }

        return in_array($newStatus->value, self::VALID_STATUS_TRANSITIONS[$currentStatus], true);
    }

    public function getValidTransitions(Orders $order): array
    {
        $currentStatus = $order->getOrderStatus()->value;

        if (!isset(self::VALID_STATUS_TRANSITIONS[$currentStatus])) {
            return [];
        }

        return array_map(
            fn (string $status) => OrderStatus::from($status),
            self::VALID_STATUS_TRANSITIONS[$currentStatus],
        );
    }

    private function buildOrderData(Request $request, UserContext $user): array
    {
        $subtotal = new MoneyFormat($this->cartService->getSubtotal());
        $total = new MoneyFormat($this->cartService->getTotalPrice());
        $tax = new MoneyFormat($this->cartService->getTaxAmount());

        return [
            'user_id' => $user->getUserId(),
            'order_number' => $this->getUniqueOrderNumber($this->ordersSaveService->getModel()),
            'order_status' => OrderStatus::DRAFT->value,
            'order_subtotal' => $subtotal->asString(),
            'tax_amount' => $tax->asString(),
            'shipping_amount' => '0.00',
            'discount_amount' => '0.00',
            'total_amount' => $total->asString(),
            'currency' => $this->cartService->getCurrencyCode(),
            'customer_email' => $user->getEmail(),
            'customer_phone' => $user->getPhone(),
            'customer_first_name' => $user->getFirstName(),
            'customer_last_name' => $user->getLastName(),
            'payment_method' => 'card',
            'is_gift' => false,
            'ip_address' => $request->getClientIp(),
            'user_agent' => $request->getUserAgent(),
            'checkout_session_id' => $this->session->getSessionId(),
        ];
    }
}