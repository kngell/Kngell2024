<?php

declare(strict_types=1);

class StockLevel extends Entity implements TimestampableInterface
{
    use EntityTimestampableTrait;

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private ?int $productId = null;
    private ?int $variantId = null;

    // Stock counts
    private int $quantity = 0;
    private int $reservedQuantity = 0;
    private int $availableQuantity = 0; // (quantity - reserved_quantity)

    // Reorder settings
    private int $lowStockThreshold = 10;
    private int $reorderPoint = 20;
    private int $reorderQuantity = 50;

    // Location
    private ?int $warehouseId;
    private ?string $shelfLocation = null;

    //Status
    private StockLevelStatus $stockLevelStatus = StockLevelStatus::IN_STOCK;
    private bool $isBackorderAllowed = false;
    // Audit

    private ?int $lastUpdatedBy = null;

    public function recomputeAvailableQuantity(): void
    {
        $this->availableQuantity = StockLevelCalculator::availableQuantity(
            $this->quantity,
            $this->reservedQuantity,
        );
    }

    public function recomputeStockLevelStatus(): void
    {
        $this->stockLevelStatus = StockLevelCalculator::status(
            $this->quantity,
            $this->availableQuantity,
            $this->lowStockThreshold,
        );
    }

    /**
     * @return int
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @param int $id
     *
     * @return StockLevel
     */
    public function setId(int $id): StockLevel
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @return int
     */
    public function getQuantity(): int
    {
        return $this->quantity;
    }

    /**
     * @param int $quantity
     *
     * @return StockLevel
     */
    public function setQuantity(int $quantity): StockLevel
    {
        $this->quantity = $quantity;

        return $this;
    }

    /**
     * @return int
     */
    public function getReservedQuantity(): int
    {
        return $this->reservedQuantity;
    }

    /**
     * @param int $reservedQuantity
     *
     * @return StockLevel
     */
    public function setReservedQuantity(int $reservedQuantity): StockLevel
    {
        $this->reservedQuantity = $reservedQuantity;

        return $this;
    }

    /**
     * @return int
     */
    public function getAvailableQuantity(): int
    {
        return $this->availableQuantity;
    }

    /**
     * @param int $availableQuantity
     *
     * @return StockLevel
     */
    public function setAvailableQuantity(int $availableQuantity): StockLevel
    {
        $this->availableQuantity = $availableQuantity;

        return $this;
    }

    /**
     * @return int
     */
    public function getLowStockThreshold(): int
    {
        return $this->lowStockThreshold;
    }

    /**
     * @param int $lowStockThreshold
     *
     * @return StockLevel
     */
    public function setLowStockThreshold(int $lowStockThreshold): StockLevel
    {
        $this->lowStockThreshold = $lowStockThreshold;

        return $this;
    }

    /**
     * @return int
     */
    public function getReorderPoint(): int
    {
        return $this->reorderPoint;
    }

    /**
     * @param int $reorderPoint
     *
     * @return StockLevel
     */
    public function setReorderPoint(int $reorderPoint): StockLevel
    {
        $this->reorderPoint = $reorderPoint;

        return $this;
    }

    /**
     * @return int
     */
    public function getReorderQuantity(): int
    {
        return $this->reorderQuantity;
    }

    /**
     * @param int $reorderQuantity
     *
     * @return StockLevel
     */
    public function setReorderQuantity(int $reorderQuantity): StockLevel
    {
        $this->reorderQuantity = $reorderQuantity;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getWarehouseId(): ?int
    {
        return $this->warehouseId;
    }

    /**
     * @param null|int $warehouseId
     *
     * @return StockLevel
     */
    public function setWarehouseId(?int $warehouseId): StockLevel
    {
        $this->warehouseId = $warehouseId;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getShelfLocation(): ?string
    {
        return $this->shelfLocation;
    }

    /**
     * @param null|string $shelfLocation
     *
     * @return StockLevel
     */
    public function setShelfLocation(?string $shelfLocation): StockLevel
    {
        $this->shelfLocation = $shelfLocation;

        return $this;
    }

    /**
     * @return StockLevelStatus
     */
    public function getStockLevelStatus(): StockLevelStatus
    {
        return $this->stockLevelStatus;
    }

    /**
     * @param StockLevelStatus $stockLevelStatus
     *
     * @return StockLevel
     */
    public function setStockLevelStatus(StockLevelStatus $stockLevelStatus): StockLevel
    {
        $this->stockLevelStatus = $stockLevelStatus;

        return $this;
    }

    /**
     * @return bool
     */
    public function getIsBackorderAllowed(): bool
    {
        return $this->isBackorderAllowed;
    }

    /**
     * @param bool $isBackorderAllowed
     *
     * @return StockLevel
     */
    public function setIsBackorderAllowed(bool $isBackorderAllowed): StockLevel
    {
        $this->isBackorderAllowed = $isBackorderAllowed;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getLastUpdatedBy(): ?int
    {
        return $this->lastUpdatedBy;
    }

    /**
     * @param null|int $lastUpdatedBy
     *
     * @return StockLevel
     */
    public function setLastUpdatedBy(?int $lastUpdatedBy): StockLevel
    {
        $this->lastUpdatedBy = $lastUpdatedBy;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getProductId(): ?int
    {
        return $this->productId;
    }

    /**
     * @param null|int $productId
     *
     * @return StockLevel
     */
    public function setProductId(?int $productId): StockLevel
    {
        $this->productId = $productId;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getVariantId(): ?int
    {
        return $this->variantId;
    }

    /**
     * @param null|int $variantId
     *
     * @return StockLevel
     */
    public function setVariantId(?int $variantId): StockLevel
    {
        $this->variantId = $variantId;

        return $this;
    }
}