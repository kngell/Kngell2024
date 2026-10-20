<?php

declare(strict_types=1);

class OrdersController extends Controller
{
    public function __construct(
        private OrderServiceInterface $orderService,
        private UserContext $userContext,
        private NavigationHistoryService $navigationHistory,
    ) {
        $this->layout(NavbarType::ECOMMERCE);
    }

    public function createNewOrder(): Response
    {
        $redirectUrl = $this->getRedirectUrl() ?? '/cart';

        $result = $this->orderService->createFromCart(
            request: $this->request,
            user: $this->userContext,
        );

        if (!$result->isSuccess()) {
            $message = $result->message ?: 'Unable to start checkout. Please try again.';
            $this->flash->add($message, MessageType::ERROR);
            return $this->redirect($redirectUrl);
        }

        return $this->redirect('/checkout');
    }
}
