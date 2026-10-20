<?php

declare(strict_types=1);

final class OrderItemSyncService
{
    public function __construct(
        private readonly OrderItemModel $orderItemModel,
        private readonly UserCartItemService $userCart,
    ) {
    }

    public function syncFromCart(int $orderId): void
    {
        if ($orderId <= 0) {
            throw new InvalidArgumentException(
                'OrderItemSyncService requires a valid order_id.',
            );
        }

        $cartData = $this->userCart->getCartData();
        if (empty($cartData->items)) {
            return;
        }

        $orderItems = $this->buildOrderItems($orderId, $cartData->items);
        if (empty($orderItems)) {
            return;
        }

        $this->orderItemModel->delete(['order_id' => $orderId]);

        $saveResult = $this->orderItemModel->save($orderItems);

        if (!$saveResult->isSuccess()) {
            throw new RuntimeException(
                "Failed to synchronize Order Items for order {$orderId}.",
            );
        }
    }

    private function buildOrderItems(int $orderId, array $cartItems): array
    {
        $orderItems = [];

        foreach ($cartItems as $cartItem) {
            if (!$cartItem instanceof CartItem) {
                continue;
            }

            $orderItems[] = [
                'order_id' => $orderId,
                'product_id' => $cartItem->getProductId(),
                'variant_id' => $cartItem->getVariantId(),
                'product_sku' => $cartItem->getSku() ?? 'default_sku',
                'product_name' => $cartItem->getName(),
                'product_description' => $cartItem->getDescription(),
                'product_image_url' => $cartItem->getImageUrl(),
                'unit_price' => $cartItem->getPriceWithoutTax()->getAmount()->toString(),
                'quantity' => $cartItem->getQuantity(),
                'total_price' => $cartItem->getTotalPrice()->getAmount()->toString(),
                'tax_rate' => $cartItem->getTaxRate(),
                'tax_amount' => $cartItem->getTaxAmount()->getAmount()->toString(),
                'discount_amount' => $cartItem->getDiscountAmount()->getAmount()->toString(),
                'attributes' => json_encode($cartItem->getAttributes()),
            ];
        }

        return $orderItems;
    }
}