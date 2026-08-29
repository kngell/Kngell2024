<?php

declare(strict_types=1);

class CreateNewOrderMiddleware implements MiddlewareInterface
{
    use OrderNumberGeneratorTrait;

    public function __construct(
        private OrdersSaveService $saveService,
        private SaveWorflowService $saveWorkflow,
        private readonly UserContext $userContext,
        private readonly UserCartItemService $userCart,
        private readonly Session $session,
        private readonly NavigationHistoryService $navigationHistory,
        private FlashInterface $flash,
    ) {
    }

    public function process(Request $request, RequestHandlerInterface $next): Response|string
    {
        $redirectUrl = $this->navigationHistory->getRedirectUrl();

        $existingOrderId = $this->session->get(GlobalKeys::ORDER_ID->value);
        if ($existingOrderId !== null) {
            return $next->handle($request);
        }

        // Validate cart
        $cartData = $this->userCart->getCartData();
        if (empty($cartData->items)) {
            $this->flash->add('Your cart is empty', FlashType::WARNING);
            return new RedirectResponse($redirectUrl);
        }

        // Create order
        $result = $this->saveWorkflow->handle(
            request: $request,
            saveService: $this->saveService,
            data: $this->configureNewOrder($request),
        );

        // Handle failure
        if (!$result->isSuccess()) {
            $this->flash->add('Unable to start checkout. Please try again.', FlashType::DANGER);
            return new RedirectResponse($redirectUrl);
        }

        // Store order ID in session
        $orderId = $result->entityId;
        $this->session->set(GlobalKeys::ORDER_ID->value, $orderId);

        return $next->handle($request);
    }

    private function configureNewOrder(Request $request): array
    {
        $subtotal = new MoneyFormat($this->userCart->getSubtotal());
        $total = new MoneyFormat($this->userCart->getTotalPrice());
        $tax = new MoneyFormat($this->userCart->getTaxAmount());

        return [
            'user_id' => $this->userContext->getUserId(),
            'order_number' => $this->getUniqueOrderNumber($this->saveService->getModel()),
            'status' => OrderStatus::DRAFT->value,
            'subtotal' => $subtotal->asString(),
            'tax_amount' => $tax->asString(),
            'shipping_amount' => '0.00',
            'discount_amount' => '0.00',
            'total_amount' => $total->asString(),
            'currency' => $this->userCart->getCurrencyCode(),
            'customer_email' => $this->userContext->getEmail(),
            'customer_phone' => $this->userContext->getPhone(),
            'customer_first_name' => $this->userContext->getFirstName(),
            'customer_last_name' => $this->userContext->getLastName(),
            'payment_method' => 'card',
            'is_gift' => false,
            'ip_address' => $request->getClientIp(),
            'user_agent' => $request->getUserAgent(),
            'checkout_session_id' => $this->session->getSessionId(),
        ];
    }
}