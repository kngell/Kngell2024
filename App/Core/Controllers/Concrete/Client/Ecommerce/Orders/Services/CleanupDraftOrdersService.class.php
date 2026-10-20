<?php

declare(strict_types=1);

class CleanupDraftOrdersService
{
    private const int DRAFT_MAX_AGE_SECONDS = 86400; // 24 hours

    public function __construct(
        private OrdersModel $orderModel,
    ) {
    }

    public function execute(): void
    {
        $result = $this->orderModel->all([
            'order_status' => OrderStatus::DRAFT->value,
        ]);

        if (!$result->exists()) {
            return;
        }

        $cutoff = new DateTimeImmutable('-' . self::DRAFT_MAX_AGE_SECONDS . ' seconds');

        foreach ($result->asArray() as $order) {
            if (!$order instanceof Orders) {
                continue;
            }

            $createdAt = $order->getCreatedAt();
            if ($createdAt === null || $createdAt >= $cutoff) {
                continue;
            }

            $this->orderModel->deleteWithOptions([
                'key' => $order->getEntityKeyField(),
                'value' => $order->getEntityPrimarykeyValue(),
            ], 'permanent');
        }
    }
}
