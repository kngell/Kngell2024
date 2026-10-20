<?php

declare(strict_types=1);

interface OrderServiceInterface
{
    public function createFromCart(Request $request, UserContext $user): SaveResult;

    public function changeStatus(Request $request, int $orderId, OrderStatus $newStatus): SaveResult;

    public function cancelOrder(Request $request, int $orderId): SaveResult;

    public function deleteOrder(int $orderId, string $deleteOption = 'soft'): DeleteResult;

    public function archiveOrder(int $orderId): DeleteResult;

    public function permanentlyDeleteOrder(int $orderId): DeleteResult;

    public function getOrder(int $orderId): ?Orders;

    public function getOrderByNumber(string $orderNumber): ?Orders;

    public function getOrderHistory(int $orderId): array;

    public function findByUser(int $userId, array $options = []): array;

    public function canTransition(Orders $order, OrderStatus $newStatus): bool;

    public function getValidTransitions(Orders $order): array;
}