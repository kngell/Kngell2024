<?php

declare(strict_types=1);

use Brick\Money\Money;

class StockMovement extends Entity implements TimestampableInterface
{
    use EntityTimestampableTrait;

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private int $stockEventId;
    private int $productId;
    private ?int $variantId = null;
    private MovementType $movementType;

    /** Signed: positive increases stock, negative decreases. */
    private int $quantity;

    private int $previousQuantity;
    private int $newQuantity;
    private StockItemCondition $itemCondition = StockItemCondition::NEW;
    private ?Money $unitCost = null;
    private ?string $reason = null;
    private ?array $metadata = null;
    private int $warehouseId;
    private ?int $performedBy = null;
    private ?string $supplierLotRef = null;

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
     * @return StockMovement
     */
    public function setId(int $id): StockMovement
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @return int
     */
    public function getStockEventId(): int
    {
        return $this->stockEventId;
    }

    /**
     * @param int $stockEventId
     *
     * @return StockMovement
     */
    public function setStockEventId(int $stockEventId): StockMovement
    {
        $this->stockEventId = $stockEventId;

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
     * @return StockMovement
     */
    public function setProductId(int $productId): StockMovement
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
     * @return StockMovement
     */
    public function setVariantId(?int $variantId): StockMovement
    {
        $this->variantId = $variantId;

        return $this;
    }

    /**
     * @return MovementType
     */
    public function getMovementType(): MovementType
    {
        return $this->movementType;
    }

    /**
     * @param MovementType $movementType
     *
     * @return StockMovement
     */
    public function setMovementType(MovementType $movementType): StockMovement
    {
        $this->movementType = $movementType;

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
     * @return StockMovement
     */
    public function setQuantity(int $quantity): StockMovement
    {
        $this->quantity = $quantity;

        return $this;
    }

    /**
     * @return int
     */
    public function getPreviousQuantity(): int
    {
        return $this->previousQuantity;
    }

    /**
     * @param int $previousQuantity
     *
     * @return StockMovement
     */
    public function setPreviousQuantity(int $previousQuantity): StockMovement
    {
        $this->previousQuantity = $previousQuantity;

        return $this;
    }

    /**
     * @return int
     */
    public function getNewQuantity(): int
    {
        return $this->newQuantity;
    }

    /**
     * @param int $newQuantity
     *
     * @return StockMovement
     */
    public function setNewQuantity(int $newQuantity): StockMovement
    {
        $this->newQuantity = $newQuantity;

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
     * @return StockMovement
     */
    public function setItemCondition(StockItemCondition $itemCondition): StockMovement
    {
        $this->itemCondition = $itemCondition;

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
     * @return StockMovement
     */
    public function setUnitCost(?Money $unitCost): StockMovement
    {
        $this->unitCost = $unitCost;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getReason(): ?string
    {
        return $this->reason;
    }

    /**
     * @param null|string $reason
     *
     * @return StockMovement
     */
    public function setReason(?string $reason): StockMovement
    {
        $this->reason = $reason;

        return $this;
    }

    /**
     * @return null|array
     */
    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    /**
     * @param null|array $metadata
     *
     * @return StockMovement
     */
    public function setMetadata(?array $metadata): StockMovement
    {
        $this->metadata = $metadata;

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
     * @return StockMovement
     */
    public function setWarehouseId(int $warehouseId): StockMovement
    {
        $this->warehouseId = $warehouseId;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getPerformedBy(): ?int
    {
        return $this->performedBy;
    }

    /**
     * @param null|int $performedBy
     *
     * @return StockMovement
     */
    public function setPerformedBy(?int $performedBy): StockMovement
    {
        $this->performedBy = $performedBy;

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
     * @return StockMovement
     */
    public function setSupplierLotRef(?string $supplierLotRef): StockMovement
    {
        $this->supplierLotRef = $supplierLotRef;

        return $this;
    }
}