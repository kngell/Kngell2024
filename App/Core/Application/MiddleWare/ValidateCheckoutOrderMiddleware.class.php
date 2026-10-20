<?php

declare(strict_types=1);
class ValidateCheckoutOrderMiddleware extends AbstractMiddleware implements MiddlewareInterface
{
    public function __construct(
        private OrdersModel $orderModel,
        private Session $session,
        private FlashInterface $flash,
    ) {
    }

    public function process(Request $request, RequestHandlerInterface $next): Response|string
    {
        $orderId = $this->session->get(GlobalKeys::ORDER_ID->value);

        if ($orderId === null) {
            $this->flash->add('Please start checkout from your cart.', MessageType::WARNING);
            return $this->redirect('/cart');
        }

        $order = $this->orderModel->find($orderId);

        if (!$order->exists()) {
            $this->session->delete(GlobalKeys::ORDER_ID->value);
            $this->flash->add('Your checkout session has expired. Please try again.', MessageType::WARNING);
            return $this->redirect('/cart');
        }
        $order = $order->asClass();
        if ($order->getStatus() !== OrderStatus::DRAFT) {
            $this->session->delete(GlobalKeys::ORDER_ID->value);
            $this->flash->add('This order has already been processed.', MessageType::WARNING);
            return $this->redirect('/cart');
        }
        $this->getApp()->instance(GlobalKeys::NEW_ORDER->value, $order);
        return $next->handle($request);
    }
}
