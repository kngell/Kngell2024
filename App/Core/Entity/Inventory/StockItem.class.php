<?php

declare(strict_types=1);

use Brick\Money\Money;

class StockItem extends Entity implements TimestampableInterface
{
    use EntityTimestampableTrait;

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private int $productId;
    private ?int $variantId = null;
    private int $warehouseId;
    private StockItemCondition $itemCondition = StockItemCondition::NEW;
    private StockTrackingMode $trackingMode = StockTrackingMode::LOT;
    private ?string $lotNumber = null;
    private ?string $serialNumber = null;
    private ?string $supplierLotRef;
    private StockLifecycleStatus $lifecycleStatus = StockLifecycleStatus::RECEIVED;
    private int $quantity;
    private int $sourceMovementId;
    private int $sourceEventId;
    private ?int $restoredFromItemId = null;
    private DateTimeImmutable $receivedAt;
    private ?Money $unitCost = null;
    private ?DateTimeImmutable $depletedAt = null;
    private ?DateTimeImmutable $projectedAt = null;
    private ?int $depletedMovementId = null;
    private ?StockDepletionReason $depletedReason = null;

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
     * @return StockItem
     */
    public function setId(int $id): StockItem
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @return int
     */
    public function getProductId(): int
    {
        return $this->productId;
    }

    /**
     * @param int $productId
     *
     * @return StockItem
     */
    public function setProductId(int $productId): StockItem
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
     * @return StockItem
     */
    public function setVariantId(?int $variantId): StockItem
    {
        $this->variantId = $variantId;

        return $this;
    }

    /**
     * @return int
     */
    public function getWarehouseId(): int
    {
        return $this->warehouseId;
    }

    /**
     * @param int $warehouseId
     *
     * @return StockItem
     */
    public function setWarehouseId(int $warehouseId): StockItem
    {
        $this->warehouseId = $warehouseId;

        return $this;
    }

    /**
     * @return StockItemCondition
     */
    public function getItemCondition(): StockItemCondition
    {
        return $this->itemCondition;
    }

    /**
     * @param StockItemCondition $itemCondition
     *
     * @return StockItem
     */
    public function setItemCondition(StockItemCondition $itemCondition): StockItem
    {
        $this->itemCondition = $itemCondition;

        return $this;
    }

    /**
     * @return StockTrackingMode
     */
    public function getTrackingMode(): StockTrackingMode
    {
        return $this->trackingMode;
    }

    /**
     * @param StockTrackingMode $trackingMode
     *
     * @return StockItem
     */
    public function setTrackingMode(StockTrackingMode $trackingMode): StockItem
    {
        $this->trackingMode = $trackingMode;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getLotNumber(): ?string
    {
        return $this->lotNumber;
    }

    /**
     * @param null|string $lotNumber
     *
     * @return StockItem
     */
    public function setLotNumber(?string $lotNumber): StockItem
    {
        $this->lotNumber = $lotNumber;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getSerialNumber(): ?string
    {
        return $this->serialNumber;
    }

    /**
     * @param null|string $serialNumber
     *
     * @return StockItem
     */
    public function setSerialNumber(?string $serialNumber): StockItem
    {
        $this->serialNumber = $serialNumber;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getSupplierLotRef(): ?string
    {
        return $this->supplierLotRef;
    }

    /**
     * @param null|string $supplierLotRef
     *
     * @return StockItem
     */
    public function setSupplierLotRef(?string $supplierLotRef): StockItem
    {
        $this->supplierLotRef = $supplierLotRef;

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
     * @return StockItem
     */
    public function setQuantity(int $quantity): StockItem
    {
        $this->quantity = $quantity;

        return $this;
    }

    /**
     * @return int
     */
    public function getSourceMovementId(): int
    {
        return $this->sourceMovementId;
    }

    /**
     * @param int $sourceMovementId
     *
     * @return StockItem
     */
    public function setSourceMovementId(int $sourceMovementId): StockItem
    {
        $this->sourceMovementId = $sourceMovementId;

        return $this;
    }

    /**
     * @return int
     */
    public function getSourceEventId(): int
    {
        return $this->sourceEventId;
    }

    /**
     * @param int $sourceEventId
     *
     * @return StockItem
     */
    public function setSourceEventId(int $sourceEventId): StockItem
    {
        $this->sourceEventId = $sourceEventId;

        return $this;
    }

    /**
     * @return DateTimeImmutable
     */
    public function getReceivedAt(): DateTimeImmutable
    {
        return $this->receivedAt;
    }

    /**
     * @param DateTimeImmutable $receivedAt
     *
     * @return StockItem
     */
    public function setReceivedAt(DateTimeImmutable $receivedAt): StockItem
    {
        $this->receivedAt = $receivedAt;

        return $this;
    }

    /**
     * @return null|Money
     */
    public function getUnitCost(): ?Money
    {
        return $this->unitCost;
    }

    /**
     * @param null|Money $unitCost
     *
     * @return StockItem
     */
    public function setUnitCost(?Money $unitCost): StockItem
    {
        $this->unitCost = $unitCost;

        return $this;
    }

    /**
     * @return null|DateTimeImmutable
     */
    public function getDepletedAt(): ?DateTimeImmutable
    {
        return $this->depletedAt;
    }

    /**
     * @param null|DateTimeImmutable $depletedAt
     *
     * @return StockItem
     */
    public function setDepletedAt(?DateTimeImmutable $depletedAt): StockItem
    {
        $this->depletedAt = $depletedAt;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getDepletedMovementId(): ?int
    {
        return $this->depletedMovementId;
    }

    /**
     * @param null|int $depletedMovementId
     *
     * @return StockItem
     */
    public function setDepletedMovementId(?int $depletedMovementId): StockItem
    {
        $this->depletedMovementId = $depletedMovementId;

        return $this;
    }

    /**
     * @return null|DateTimeImmutable
     */
    public function getProjectedAt(): ?DateTimeImmutable
    {
        return $this->projectedAt;
    }

    /**
     * @param null|DateTimeImmutable $projectedAt
     *
     * @return StockItem
     */
    public function setProjectedAt(?DateTimeImmutable $projectedAt): StockItem
    {
        $this->projectedAt = $projectedAt;

        return $this;
    }

    /**
     * @return null|StockDepletionReason
     */
    public function getDepletedReason(): ?StockDepletionReason
    {
        return $this->depletedReason;
    }

    /**
     * @param null|StockDepletionReason $depletedReason
     *
     * @return StockItem
     */
    public function setDepletedReason(?StockDepletionReason $depletedReason): StockItem
    {
        $this->depletedReason = $depletedReason;

        return $this;
    }

    /**
     * @return StockLifecycleStatus
     */
    public function getLifecycleStatus(): StockLifecycleStatus
    {
        return $this->lifecycleStatus;
    }

    /**
     * @param StockLifecycleStatus $lifecycleStatus
     *
     * @return StockItem
     */
    public function setLifecycleStatus(StockLifecycleStatus $lifecycleStatus): StockItem
    {
        $this->lifecycleStatus = $lifecycleStatus;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getRestoredFromItemId(): ?int
    {
        return $this->restoredFromItemId;
    }

    /**
     * @param null|int $restoredFromItemId
     *
     * @return StockItem
     */
    public function setRestoredFromItemId(?int $restoredFromItemId): StockItem
    {
        $this->restoredFromItemId = $restoredFromItemId;

        return $this;
    }
}