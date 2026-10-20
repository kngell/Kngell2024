<?php

declare(strict_types=1);

class ProductDeleteValidator extends AbstractDeleteValidator
{
    public function __construct(
        private ProductModel $model,
    ) {
    }

    #[Override]
    public function getEntityKeyfield(): ?string
    {
        return $this->model->getEntityKeyfield(); // Fixed: was getEntiKeyField()
    }

    #[Override]
    protected function getLabel(): string
    {
        return DeletionLabel::PRODUCT->value;
    }

    #[Override]
    protected function findRecord(array $id): ?Product
    {
        return $this->model->getProductById($id['value'], $id['key']);
    }

    #[Override]
    protected function resolveDisplayName(Entity $record): ?string
    {
        if (!$record instanceof Product) {
            return null;
        }
        return $record->getName();
    }

    #[Override]
    protected function resolveDisplayImage(Entity $record): ?string
    {
        if (!$record instanceof Product) {
            return null;
        }
        return $record->getMainImage();
    }

    #[Override]
    protected function populateMetadata(Entity $record, DeletionValidatorResult $result): void
    {
        if (!$record instanceof Product) {
            return;
        }
        $result->setMetadata('sku', $record->getSku());
        $result->setMetadata('stock_quantity', $record->getStockQuantity());
    }

    #[Override]
    protected function checkBusinessRules(array $id, Entity $record, DeletionValidatorResult $result): void
    {
        if (!$record instanceof Product) {
            return;
        }

        if ($this->hasActiveOrders($id)) {
            $result->addWarning(
                'This product has active orders. '
                . 'It will be marked as unavailable but kept for order history.',
            );
        }

        if ($record->getIsFeatured()) {
            $result->addWarning(
                'This product is currently featured on the homepage.',
            );
        }

        if ($this->isInUserCarts($id)) {
            $result->addWarning(
                'This product is in user shopping carts. '
                . 'It will be removed from carts upon deletion.',
            );
        }
    }

    private function hasActiveOrders(array $id): bool
    {
        // TODO: Implement
        return false;
    }

    private function isInUserCarts(array $id): bool
    {
        // TODO: Implement
        return false;
    }
}