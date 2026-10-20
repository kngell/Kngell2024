<?php

declare(strict_types=1);

class ProductDeleteService extends AbstractDeleteService
{
    public function __construct(
        private ProductModel $model,
    ) {
    }

    public function findRecord(array $id): ?Entity
    {
        $product = $this->model->getProductById($id['value'], $id['key']);
        if (!$product->isTracking()) {
            $product->track();
        }
        $this->model->addToIdentityMap($product);
        return $product;
    }

    public function getLabel(): string
    {
        return DeletionLabel::PRODUCT->value;
    }

    public function getEventName(): string
    {
        return 'product.deleted';
    }

    public function resolveDisplayName(object $record): string
    {
        /* @var Product $record */
        return $record->getName();
    }

    public function buildDeletionEvent(
        EventDataDTO $dto,
    ): AbstractEvent {
        return new ProductEvent($dto);
    }

    /**
     * @param Product $product
     * @param string $deleteOption
     *
     * @return QueryResult
     */
    public function performDelete(
        Entity $product,
        string $deleteOption,
    ): QueryResult {
        return $this->model->deleteEntity($product, $deleteOption);
    }

    public function getEntityManager(): mixed
    {
        return $this->model->getEntityManager();
    }

    public function clearModelState(): void
    {
        $this->model->clearState();
    }

    protected function getEventClassName(): ?string
    {
        return ProductEvent::class;
    }
}