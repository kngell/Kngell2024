<?php

declare(strict_types=1);

class OrdersDeleteValidator extends AbstractDeleteValidator
{
    public function __construct(
        private OrdersModel $model,
        private OrderItemModel $orderItemModel,
        private PaymentAttemptModel $paymentAttemptModel,
    ) {
    }

    public function getEntityKeyfield(): ?string
    {
        return $this->model->getEntityKeyfield();
    }

    protected function getLabel(): string
    {
        return DeletionLabel::ORDERS->value;
    }

    protected function findRecord(array $id): ?Orders
    {
        return $this->model->one([$id['key'] => $id['value']])?->asClass();
    }

    /**
     * @param Orders $record
     *
     * @return string
     */
    protected function resolveDisplayName(Entity $record): string
    {
        /* @var Orders $record */
        return $record->getOrderNumber() ?? 'Order #' . $record->getId();
    }

    protected function resolveDisplayImage(Entity $record): ?string
    {
        return null; // Orders don't have images
    }

    /**
     * @param Orders $record
     * @param DeletionValidatorResult $result
     *
     * @return void
     */
    protected function populateMetadata(Entity $record, DeletionValidatorResult $result): void
    {
        $result->setMetadata('order_number', $record->getOrderNumber());
        $result->setMetadata('status', $record->getOrderStatus()->value);
        $result->setMetadata('total', $record->getTotalAmount()->getAmount());
        $result->setMetadata('user_id', $record->getUserId());
    }

    protected function checkBusinessRules(array $id, Entity $record, DeletionValidatorResult $result): void
    {
        /** @var Orders $record */
        $status = $record->getOrderStatus();

        // Cannot delete paid orders
        if ($status === OrderStatus::PAID) {
            $result->addError(
                'Cannot delete a paid order. Please process a refund first.',
            );
        }

        // Cannot delete orders with payment attempts
        $paymentAttempts = $this->paymentAttemptModel->count(['order_id' => $record->getId()]);
        if ($paymentAttempts > 0) {
            $result->addWarning(
                'This order has ' . $paymentAttempts . ' payment attempt(s). Deleting will remove them.',
            );
        }

        // Check if order has items
        $itemCount = $this->orderItemModel->count(['order_id' => $record->getId()]);
        if ($itemCount === 0) {
            $result->addWarning(
                'This order has no items. It may be incomplete.',
            );
        }

        // Cannot delete orders that are being processed
        if ($status === OrderStatus::PENDING) {
            $result->addWarning(
                'This order is currently pending. Deleting will cancel the payment process.',
            );
        }

        // Check if order is recent (within last hour) - might be in process
        $createdAt = $record->getCreatedAt();
        if ($createdAt !== null) {
            $now = new DateTimeImmutable();
            $diff = $now->getTimestamp() - $createdAt->getTimestamp();

            if ($diff < 3600 && $status === OrderStatus::DRAFT) {
                $result->addWarning(
                    'This order was created less than an hour ago and is still a draft.',
                );
            }
        }
    }
}