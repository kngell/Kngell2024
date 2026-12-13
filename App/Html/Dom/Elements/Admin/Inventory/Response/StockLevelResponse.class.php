<?php

declare(strict_types=1);

final class StockLevelResponse extends AbstractBaseEntityResponse
{
    use EntityDisplayTrait;

    public function __construct(
        array $image,
        ?StockLevel $stockLevel,
        bool $isDefault = false,
    ) {
        parent::__construct($image, $stockLevel, $isDefault);
    }

    public function getEntity(): ?StockLevel
    {
        /* @var StockLevel|null */
        return parent::getEntity();
    }

    // ─── Typed accessors ────────────────────────────────────────

    public function getQuantity(): int
    {
        return $this->getEntity()?->getQuantity() ?? 0;
    }

    public function getProductId(): ?int
    {
        return $this->getEntity()?->getProductId();
    }

    public function getVariantId(): ?int
    {
        return $this->getEntity()?->getVariantId();
    }

    public function getWarehouseId(): ?int
    {
        return $this->getEntity()?->getWarehouseId();
    }

    public function getAvailableQuantity(): int
    {
        return $this->getEntity()?->getAvailableQuantity() ?? 0;
    }

    #[Override]
    public function getPresentationData(
        ?HtmlSectionPresentationService $presentation = null,
    ): array {
        $entity = $this->getEntity();
        if ($entity === null) {
            return [];
        }

        return [
            'product_id' => $entity->getProductId(),
            'variant_id' => $entity->getVariantId(),
            'warehouse_id' => $entity->getWarehouseId(),
            'quantity' => $entity->getQuantity(),
            'reserved_quantity' => $entity->getReservedQuantity(),
            'available_quantity' => $entity->getAvailableQuantity(),
            'stock_level_status' => $entity->getStockLevelStatus()->value,
            'shelf_location' => $entity->getShelfLocation(),
        ];
    }
}