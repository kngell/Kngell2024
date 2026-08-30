<?php

declare(strict_types=1);

class OrdersController extends Controller
{
    use OrderNumberGeneratorTrait;

    public function __construct(
        private OrdersSaveService $ordersSaveService,
        private SaveWorflowService $saveWorkflow,
        private UserCartItemService $cartService,
        private UserContext $userContext,
        private Session $session,
        private NavigationHistoryService $navigationHistory,
        private FlashInterface $flash,
    ) {
        $this->layout(NavbarType::ECOMMERCE);
    }

    public function createNewOrder(): Response
    {
        $redirectUrl = $this->navigationHistory->getRedirectUrl() ?? '/cart';

        $existingOrderId = $this->session->get(GlobalKeys::ORDER_ID->value);
        if ($existingOrderId !== null) {
            $model = $this->ordersSaveService->getModel();
            $result = $model->getById($existingOrderId);
            if ($result->exists()) {
                /** @var Orders */
                $order = $result->asClass();
                if ($order->getStatus() === OrderStatus::DRAFT) {
                    return $this->redirect('/checkout');
                }
                $this->session->delete(GlobalKeys::ORDER_ID->value);
            }
        }

        $cartData = $this->cartService->getCartData();
        if (empty($cartData->items)) {
            $this->flash->add('Your cart is empty', FlashType::WARNING);
            return $this->redirect($redirectUrl);
        }

        $result = $this->saveWorkflow->handle(
            request: $this->request,
            saveService: $this->ordersSaveService,
            data: $this->configureNewOrder(),
        );

        if (!$result->isSuccess()) {
            $this->flash->add('Unable to start checkout. Please try again.', FlashType::DANGER);
            return $this->redirect($redirectUrl);
        }

        $this->session->set(GlobalKeys::ORDER_ID->value, $result->entityId);

        return $this->redirect('/checkout');
    }

    private function configureNewOrder(): array
    {
        $subtotal = new MoneyFormat($this->cartService->getSubtotal());
        $total = new MoneyFormat($this->cartService->getTotalPrice());
        $tax = new MoneyFormat($this->cartService->getTaxAmount());

        return [
            'user_id' => $this->userContext->getUserId(),
            'order_number' => $this->getUniqueOrderNumber($this->ordersSaveService->getModel()),
            'status' => OrderStatus::DRAFT->value,
            'subtotal' => $subtotal->asString(),
            'tax_amount' => $tax->asString(),
            'shipping_amount' => '0.00',
            'discount_amount' => '0.00',
            'total_amount' => $total->asString(),
            'currency' => $this->cartService->getCurrencyCode(),
            'customer_email' => $this->userContext->getEmail(),
            'customer_phone' => $this->userContext->getPhone(),
            'customer_first_name' => $this->userContext->getFirstName(),
            'customer_last_name' => $this->userContext->getLastName(),
            'payment_method' => 'card',
            'is_gift' => false,
            'ip_address' => $this->request->getClientIp(),
            'user_agent' => $this->request->getUserAgent(),
            'checkout_session_id' => $this->session->getSessionId(),
        ];
    }
}
