<?php

declare(strict_types=1);

class SyncOrderItemListener implements EventListenerInterface
{
    public function __construct(
        private readonly OrderItemSyncService $orderItemSync,
    ) {
    }

    public function handle(EventInterface $event): ?object
    {
        $orderId = (int) ($event->getData()->getEntityId() ?? 0);
        $this->orderItemSync->syncFromCart($orderId);
        return null;
    }
}