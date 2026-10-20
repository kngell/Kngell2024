<?php

declare(strict_types=1);

use Brick\Money\Money;
use Psr\Log\LoggerInterface;

final class CheckoutOrderProcessor
{
    public function __construct(
        private readonly UserCartItemService $userCartService,
        private readonly UserContext $userContext,
        private readonly SessionInterface $session,
        private readonly LoggerInterface $logger,
        private readonly OrdersModel $ordersModel,
        private readonly MoneyManager $moneyManager,
        private readonly ObfuscatorManager $obfuscator,
        private readonly CheckoutShippingService $shippingService,
        private readonly OrderItemSyncService $orderItemSync,
    ) {
    }

    public function process(CheckoutState $state, ?string $summaryHtml, array $finalData = []): array
    {
        $cartData = $this->userCartService->getCartData();
        if (empty($cartData->items)) {
            return $this->error('Your cart is empty', 'EMPTY_CART');
        }

        // The draft order is created once by the POST /checkout/start workflow
        // and is the single source of truth for the order. This processor only
        // finalizes it with the choices made during checkout.
        $orderId = $this->getDraftOrderId();
        if ($orderId === null) {
            return $this->error(
                'Your checkout session has expired. Please start a new checkout.',
                'ORDER_NOT_STARTED',
            );
        }

        $order = $this->loadDraftOrder($orderId);
        if ($order === null) {
            return $this->error(
                'The draft order for this checkout could not be found.',
                'ORDER_NOT_FOUND',
            );
        }

        $orderData = $this->buildOrderData($state, $order, $finalData);

        $saveResult = $this->ordersModel->save($orderData);
        if (!$saveResult->isSuccess()) {
            $this->logger->error('Failed to finalize order', [
                'orderId' => $orderId,
                'affectedRows' => $saveResult->getAffectedRows(),
                'skipReason' => $saveResult->getSkipReason(),
            ]);

            return $this->error(
                'We could not finalize your order. Please try again.',
                'ORDER_UPDATE_FAILED',
            );
        }

        // Re-snapshot cart items so the finalized order matches the cart
        // exactly as it was at checkout completion.
        $this->orderItemSync->syncFromCart($orderId);

        // Payment is processed as part of finalization, so the session
        // order id and checkout state are consumed here.
        $this->userCartService->clearCart();
        $this->clearCheckoutSession($order->getOrderNumber(), $orderId);
        $this->session->delete(GlobalKeys::ORDER_ID->value);

        $this->logger->info('Order processed successfully', [
            'orderNumber' => $order->getOrderNumber(),
            'orderId' => $orderId,
            'userId' => $this->userContext->getUserId(),
        ]);

        return [
            'success' => true,
            'message' => 'Your order has been placed successfully!',
            'orderId' => $orderId,
            'orderNumber' => $order->getOrderNumber(),
            'redirect' => "/order-confirmation/{$order->getOrderNumber()}",
            'operation' => 'update',
        ];
    }

    private function buildOrderData(CheckoutState $state, Orders $order, array $finalData): array
    {
        $steps = $state->getSteps();

        $subtotal = $this->userCartService->getSubtotal();
        $tax = $this->userCartService->getTaxAmount();
        $shipping = $this->resolveShippingAmount($state, $subtotal);
        $total = $this->moneyManager->sumMoney([$subtotal, $tax, $shipping]);

        $paymentMethod = $state->getPaymentMethod();
        if ($paymentMethod === null) {
            throw new RuntimeException('A payment method must be selected to finalize the order.');
        }

        $shippingAddressId = $this->resolveAddressId($state->getShippingAddress());
        $billingAddressId = $this->resolveAddressId($state->getBillingAddress());
        $billingSameAsShipping = !empty($steps['step2']['billingSameAsShipping']);
        if ($billingAddressId === null && $billingSameAsShipping) {
            $billingAddressId = $shippingAddressId;
        }

        $method = $this->selectedShippingMethod($state);
        $isGift = !empty($steps['step3']['isGift']);

        return [
            'id' => $order->getId(),
            'status' => OrderStatus::PAID->value,
            'subtotal' => (string) $subtotal->getAmount(),
            'tax_amount' => (string) $tax->getAmount(),
            'shipping_amount' => (string) $shipping->getAmount(),
            'discount_amount' => '0.00',
            'total_amount' => (string) $total->getAmount(),
            'shipping_address_id' => $shippingAddressId,
            'billing_address_id' => $billingAddressId,
            'shipping_method_code' => $method['code'] ?? null,
            'shipping_carrier' => $method['carrier'] ?? null,
            'payment_method' => $paymentMethod->type->value,
            'payment_status' => PaymentStatus::SUCCEEDED->value,
            'paid_at' => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
            'is_gift' => $isGift,
            'gift_message' => $isGift ? ($steps['step3']['giftMessage'] ?? null) : null,
            'notes' => !empty($finalData['notes']) ? (string) $finalData['notes'] : null,
        ];
    }

    private function resolveShippingAmount(CheckoutState $state, Money $subtotal): Money
    {
        $method = $this->selectedShippingMethod($state);

        if ($method === null) {
            return $this->moneyManager->zero($subtotal->getCurrency()->getCurrencyCode());
        }

        return $this->moneyManager->createMoney(
            $method['rateCalculatedRaw'],
            $subtotal->getCurrency()->getCurrencyCode(),
        );
    }

    private function selectedShippingMethod(CheckoutState $state): ?array
    {
        $methods = $this->shippingService->getShippingMethods($state);

        return $this->shippingService->getSelectedMethod($methods, $state);
    }

    private function resolveAddressId(?string $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($this->obfuscator->isObfuscated($value)) {
            return $this->obfuscator->deobfuscate($value);
        }

        return ctype_digit($value) ? (int) $value : null;
    }

    private function getDraftOrderId(): ?int
    {
        $orderId = $this->session->get(GlobalKeys::ORDER_ID->value);

        if (!is_int($orderId) && !ctype_digit((string) $orderId)) {
            return null;
        }

        return (int) $orderId;
    }

    private function loadDraftOrder(int $orderId): ?Orders
    {
        $result = $this->ordersModel->one(['id' => $orderId]);

        if (!$result->isSuccess()) {
            return null;
        }

        $entity = $result->asClass();

        return $entity instanceof Orders && $entity->getId() > 0 ? $entity : null;
    }

    private function clearCheckoutSession(string $orderNumber, int $orderId): void
    {
        $this->session->set('checkout_data', [
            'orderNumber' => $orderNumber,
            'orderId' => $orderId,
            'completed' => true,
            'completedAt' => time(),
        ]);
    }

    private function error(string $message, string $code): array
    {
        return [
            'success' => false,
            'error' => $message,
            'errorCode' => $code,
            'operation' => 'update',
        ];
    }
}
