<?php

declare(strict_types=1);

use Brick\Money\Money;

class OrderItem extends Entity implements TimestampableInterface
{
    use EntityTimestampableTrait;

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private int $orderId;

    // Product reference
    private int $productId;
    private ?int $variantId = null;          // ✅ Made nullable (simple products have no variant)
    private string $productSku;

    // Denormalized product snapshot
    private string $productName;
    private ?string $productDescription = null;  // ✅ Made nullable
    private ?string $productImageUrl = null;     // ✅ Made nullable

    // Product attributes snapshot (e.g., {"size":"M","color":"Blue"})
    private ?array $attributes = null;            // ✅ Added for completeness

    //Warehouse and fulfillment
    private ?int $assignedWarehouseId = null;     // ✅ Nullable, as not all items may be assigned to a warehouse immediately
    private ?int $pickedBy = null;
    private ?DateTimeImmutable $pickedAt = null;
    private ?int $fulfilledFromWarehouseId = null; // ✅ Nullable, as fulfillment may

    // Pricing
    private Money $unitPrice;
    private int $quantity;
    private Money $totalPrice;
    private float $taxRate = 0.00;             // ✅ Tax rate as percentage (e.g., 20.00 for 20%)
    private Money $taxAmount;
    private Money $discountAmount;

    public function __construct(
        EntityDependenciesFactoryInterface $dependencies,
        string $currency = 'EUR',
        array $tableAlias = [],
        array $tableMap = [],
    ) {
        $this->taxAmount = Money::zero($currency);      // ✅ Fixed
        $this->discountAmount = Money::zero($currency);
        $this->unitPrice = Money::zero($currency);
        $this->totalPrice = Money::zero($currency);

        parent::__construct($dependencies, $tableAlias, $tableMap);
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
     * @return OrderItem
     */
    public function setId(int $id): OrderItem
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @return int
     */
    public function getOrderId(): int
    {
        return $this->orderId;
    }

    /**
     * @param int $orderId
     *
     * @return OrderItem
     */
    public function setOrderId(int $orderId): OrderItem
    {
        $this->orderId = $orderId;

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
     * @return OrderItem
     */
    public function setProductId(int $productId): OrderItem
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
     * @return OrderItem
     */
    public function setVariantId(?int $variantId): OrderItem
    {
        $this->variantId = $variantId;

        return $this;
    }

    /**
     * @return string
     */
    public function getProductSku(): string
    {
        return $this->productSku;
    }

    /**
     * @param string $productSku
     *
     * @return OrderItem
     */
    public function setProductSku(string $productSku): OrderItem
    {
        $this->productSku = $productSku;

        return $this;
    }

    /**
     * @return string
     */
    public function getProductName(): string
    {
        return $this->productName;
    }

    /**
     * @param string $productName
     *
     * @return OrderItem
     */
    public function setProductName(string $productName): OrderItem
    {
        $this->productName = $productName;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getProductDescription(): ?string
    {
        return $this->productDescription;
    }

    /**
     * @param null|string $productDescription
     *
     * @return OrderItem
     */
    public function setProductDescription(?string $productDescription): OrderItem
    {
        $this->productDescription = $productDescription;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getProductImageUrl(): ?string
    {
        return $this->productImageUrl;
    }

    /**
     * @param null|string $productImageUrl
     *
     * @return OrderItem
     */
    public function setProductImageUrl(?string $productImageUrl): OrderItem
    {
        $this->productImageUrl = $productImageUrl;

        return $this;
    }

    /**
     * @return null|array
     */
    public function getAttributes(): ?array
    {
        return $this->attributes;
    }

    /**
     * @param null|array $attributes
     *
     * @return OrderItem
     */
    public function setAttributes(?array $attributes): OrderItem
    {
        $this->attributes = $attributes;

        return $this;
    }

    /**
     * @return Money
     */
    public function getUnitPrice(): Money
    {
        return $this->unitPrice;
    }

    /**
     * @param Money $unitPrice
     *
     * @return OrderItem
     */
    public function setUnitPrice(Money $unitPrice): OrderItem
    {
        $this->unitPrice = $unitPrice;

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
     * @return OrderItem
     */
    public function setQuantity(int $quantity): OrderItem
    {
        $this->quantity = $quantity;

        return $this;
    }

    /**
     * @return Money
     */
    public function getTotalPrice(): Money
    {
        return $this->totalPrice;
    }

    /**
     * @param Money $totalPrice
     *
     * @return OrderItem
     */
    public function setTotalPrice(Money $totalPrice): OrderItem
    {
        $this->totalPrice = $totalPrice;

        return $this;
    }

    /**
     * @return float
     */
    public function getTaxRate(): float
    {
        return $this->taxRate;
    }

    /**
     * @param float $taxRate
     *
     * @return OrderItem
     */
    public function setTaxRate(float $taxRate): OrderItem
    {
        $this->taxRate = $taxRate;

        return $this;
    }

    /**
     * @return Money
     */
    public function getTaxAmount(): Money
    {
        return $this->taxAmount;
    }

    /**
     * @param Money $taxAmount
     *
     * @return OrderItem
     */
    public function setTaxAmount(Money $taxAmount): OrderItem
    {
        $this->taxAmount = $taxAmount;

        return $this;
    }

    /**
     * @return Money
     */
    public function getDiscountAmount(): Money
    {
        return $this->discountAmount;
    }

    /**
     * @param Money $discountAmount
     *
     * @return OrderItem
     */
    public function setDiscountAmount(Money $discountAmount): OrderItem
    {
        $this->discountAmount = $discountAmount;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getAssignedWarehouseId(): ?int
    {
        return $this->assignedWarehouseId;
    }

    /**
     * @param null|int $assignedWarehouseId
     *
     * @return OrderItem
     */
    public function setAssignedWarehouseId(?int $assignedWarehouseId): OrderItem
    {
        $this->assignedWarehouseId = $assignedWarehouseId;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getPickedBy(): ?int
    {
        return $this->pickedBy;
    }

    /**
     * @param null|int $pickedBy
     *
     * @return OrderItem
     */
    public function setPickedBy(?int $pickedBy): OrderItem
    {
        $this->pickedBy = $pickedBy;

        return $this;
    }

    /**
     * @return null|DateTimeImmutable
     */
    public function getPickedAt(): ?DateTimeImmutable
    {
        return $this->pickedAt;
    }

    /**
     * @param null|DateTimeImmutable $pickedAt
     *
     * @return OrderItem
     */
    public function setPickedAt(?DateTimeImmutable $pickedAt): OrderItem
    {
        $this->pickedAt = $pickedAt;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getFulfilledFromWarehouseId(): ?int
    {
        return $this->fulfilledFromWarehouseId;
    }

    /**
     * @param null|int $fulfilledFromWarehouseId
     *
     * @return OrderItem
     */
    public function setFulfilledFromWarehouseId(?int $fulfilledFromWarehouseId): OrderItem
    {
        $this->fulfilledFromWarehouseId = $fulfilledFromWarehouseId;

        return $this;
    }
}