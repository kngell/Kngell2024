<?php

declare(strict_types=1);

final class OrderCreationService
{
    use OrderNumberGeneratorTrait;

    public function __construct(
        private UserCartItemService $cartService,
        private Session $session,
    ) {
    }

    public function buildOrderDataFromCart(Request $request, UserContext $user, OrdersModel $model): array
    {
        $cartData = $this->cartService->getCartData();

        if (empty($cartData->items)) {
            throw new OrdersBusinessException('Cannot create order from empty cart');
        }

        $subtotal = new MoneyFormat($this->cartService->getSubtotal());
        $total = new MoneyFormat($this->cartService->getTotalPrice());
        $tax = new MoneyFormat($this->cartService->getTaxAmount());

        return [
            'user_id' => $user->getUserId(),
            'order_number' => $this->getUniqueOrderNumber($model),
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

    public function getExistingDraftId(): ?int
    {
        return $this->session->get(GlobalKeys::ORDER_ID->value);
    }

    public function clearDraftSession(): void
    {
        $this->session->delete(GlobalKeys::ORDER_ID->value);
    }

    public function storeOrderIdInSession(int $orderId): void
    {
        $this->session->set(GlobalKeys::ORDER_ID->value, $orderId);
    }

    public function validateCart(): void
    {
        $cartData = $this->cartService->getCartData();
        if (empty($cartData->items)) {
            throw new OrdersBusinessException('Cannot create order from empty cart');
        }
    }
}
