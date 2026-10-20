<?php

declare(strict_types=1);

use Brick\Money\Money;

final class StockMovementShow extends Entity implements TimestampableInterface
{
    use EntityTimestampableTrait;

    protected const array RELATIONSHIPS = [
        'warehouse' => [
            'class' => WarehouseShow::class,
            'type' => 'one-to-one',
            'collection' => false,
            'foreign_key' => 'warehouse_id',
            'property' => 'warehouse',
        ],
        'user' => [
            'class' => User::class,
            'type' => 'one-to-one',
            'collection' => false,
            'foreign_key' => 'performed_by',
            'property' => 'performedBy',
        ],
        'product' => [
            'class' => ProductShow::class,
            'type' => 'one-to-one',
            'collection' => false,
            'foreign_key' => 'product_id',
            'property' => 'product',
        ],
        'product_variation' => [
            'class' => ProductVariationShow::class,
            'type' => 'one-to-one',
            'collection' => false,
            'foreign_key' => 'variant_id',
            'property' => 'variant',
        ],
    ];

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private int $stockEventId;
    private ProductShow $product;
    private ?ProductVariationShow $variant = null;
    private MovementType $movementType;

    /** Signed: positive increases stock, negative decreases. */
    private int $quantity;

    private int $previousQuantity;
    private int $newQuantity;
    private StockItemCondition $itemCondition = StockItemCondition::NEW;
    private ?Money $unitCost = null;
    private ?string $reason = null;
    private ?array $metadata = null;
    private WarehouseShow $warehouse;
    private ?User $performedBy = null;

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
     * @return StockMovementShow
     */
    public function setId(int $id): StockMovementShow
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
     * @return StockMovementShow
     */
    public function setStockEventId(int $stockEventId): StockMovementShow
    {
        $this->stockEventId = $stockEventId;

        return $this;
    }

    /**
     * @return null|ProductVariationShow
     */
    public function getVariant(): ?ProductVariationShow
    {
        return $this->variant;
    }

    /**
     * @param null|ProductVariationShow $variant
     *
     * @return StockMovementShow
     */
    public function setVariant(?ProductVariationShow $variant): StockMovementShow
    {
        $this->variant = $variant;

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
     * @return StockMovementShow
     */
    public function setMovementType(MovementType $movementType): StockMovementShow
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
     * @return StockMovementShow
     */
    public function setQuantity(int $quantity): StockMovementShow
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
     * @return StockMovementShow
     */
    public function setPreviousQuantity(int $previousQuantity): StockMovementShow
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
     * @return StockMovementShow
     */
    public function setNewQuantity(int $newQuantity): StockMovementShow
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
     * @return StockMovementShow
     */
    public function setItemCondition(StockItemCondition $itemCondition): StockMovementShow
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
     * @return StockMovementShow
     */
    public function setUnitCost(?Money $unitCost): StockMovementShow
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
     * @return StockMovementShow
     */
    public function setReason(?string $reason): StockMovementShow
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
     * @return StockMovementShow
     */
    public function setMetadata(?array $metadata): StockMovementShow
    {
        $this->metadata = $metadata;

        return $this;
    }

    /**
     * @return WarehouseShow
     */
    public function getWarehouse(): WarehouseShow
    {
        return $this->warehouse;
    }

    /**
     * @param WarehouseShow $warehouse
     *
     * @return StockMovementShow
     */
    public function setWarehouse(WarehouseShow $warehouse): StockMovementShow
    {
        $this->warehouse = $warehouse;

        return $this;
    }

    /**
     * @return null|User
     */
    public function getPerformedBy(): ?User
    {
        return $this->performedBy;
    }

    /**
     * @param null|User $performedBy
     *
     * @return StockMovementShow
     */
    public function setPerformedBy(?User $performedBy): StockMovementShow
    {
        $this->performedBy = $performedBy;

        return $this;
    }

    /**
     * @return ProductShow
     */
    public function getProduct(): ProductShow
    {
        return $this->product;
    }

    /**
     * @param ProductShow $product
     *
     * @return StockMovementShow
     */
    public function setProduct(ProductShow $product): StockMovementShow
    {
        $this->product = $product;

        return $this;
    }
}