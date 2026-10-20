<?php

declare(strict_types=1);

class ValidateUserCartMiddleware extends AbstractMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly UserCartItemService $userCart,
        private readonly NavigationHistoryService $navigationHistory,
        private FlashInterface $flash,
    ) {
    }

    public function process(Request $request, RequestHandlerInterface $next): Response|string
    {
        $cartData = $this->userCart->getCartData();
        if (empty($cartData->items)) {
            $this->flash->add('Your cart is empty', MessageType::WARNING);
            return new RedirectResponse($this->navigationHistory->getRedirectUrl());
        }

        return $next->handle($request);
    }
}
