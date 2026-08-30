<?php

declare(strict_types=1);

class OrdersController extends Controller
{
    public function __construct(
        private OrdersSaveService $ordersSaveService,
        private UserCartItemService $cartService,
        private Session $session,
        private NavigationHistoryService $navigationHistory,
        private FlashInterface $flash,
    ) {
        $this->layout(NavbarType::ECOMMERCE);
    }

    public function createNewOrder(): Response
    {
        $redirectUrl = $this->navigationHistory->getRedirectUrl() ?? '/cart';

        $orderId = $this->session->get(GlobalKeys::ORDER_ID->value);
        if ($orderId === null) {
            $this->flash->add('Unable to start checkout. Please try again.', FlashType::DANGER);
            return new RedirectResponse($redirectUrl);
        }

        $cartData = $this->cartService->getCartData();
        if (empty($cartData->items)) {
            $this->flash->add('Your cart is empty', FlashType::WARNING);
            return new RedirectResponse($redirectUrl);
        }

        $result = $this->ordersSaveService->getModel()->find((int) $orderId);
        if ($result->isEmpty()) {
            $this->flash->add('Your order could not be found. Please try again.', FlashType::DANGER);
            $this->session->delete(GlobalKeys::ORDER_ID->value);
            return new RedirectResponse($redirectUrl);
        }

        return new RedirectResponse('/checkout', HttpStatusCode::HTTP_SEE_OTHER->value);
    }
}
