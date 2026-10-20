<?php

declare(strict_types=1);

use Ramsey\Uuid\UuidInterface;

class InventoryReservation extends Entity implements TimestampableInterface
{
    use EntityTimestampableTrait;

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::UUID)]
    private UuidInterface $id;

    private int $orderId;
    private int $productId;
    private int $variantId;
    private int $warehouseId;
    private int $quantity;
    private MouvementStatus $mouvementStatus = MouvementStatus::PENDING;
    private ?string $reason = null;
    private array $metadata = [];
    private DateTimeImmutable $expiresAt;
    private ?DateTimeImmutable $confirmedAt = null;
    private ?DateTimeImmutable $releasedAt = null;

    /**
     * @return UuidInterface
     */
    public function getId(): UuidInterface
    {
        return $this->id;
    }

    /**
     * @param UuidInterface $id
     *
     * @return InventoryReservation
     */
    public function setId(UuidInterface $id): InventoryReservation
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
     * @return InventoryReservation
     */
    public function setOrderId(int $orderId): InventoryReservation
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
     * @return InventoryReservation
     */
    public function setProductId(int $productId): InventoryReservation
    {
        $this->productId = $productId;

        return $this;
    }

    /**
     * @return int
     */
    public function getVariantId(): int
    {
        return $this->variantId;
    }

    /**
     * @param int $variantId
     *
     * @return InventoryReservation
     */
    public function setVariantId(int $variantId): InventoryReservation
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
     * @return InventoryReservation
     */
    public function setWarehouseId(int $warehouseId): InventoryReservation
    {
        $this->warehouseId = $warehouseId;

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
     * @return InventoryReservation
     */
    public function setQuantity(int $quantity): InventoryReservation
    {
        $this->quantity = $quantity;

        return $this;
    }

    /**
     * @return MouvementStatus
     */
    public function getMouvementStatus(): MouvementStatus
    {
        return $this->mouvementStatus;
    }

    /**
     * @param MouvementStatus $mouvementStatus
     *
     * @return InventoryReservation
     */
    public function setMouvementStatus(MouvementStatus $mouvementStatus): InventoryReservation
    {
        $this->mouvementStatus = $mouvementStatus;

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
     * @return InventoryReservation
     */
    public function setReason(?string $reason): InventoryReservation
    {
        $this->reason = $reason;

        return $this;
    }

    /**
     * @return array
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    /**
     * @param array $metadata
     *
     * @return InventoryReservation
     */
    public function setMetadata(array $metadata): InventoryReservation
    {
        $this->metadata = $metadata;

        return $this;
    }

    /**
     * @return DateTimeImmutable
     */
    public function getExpiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    /**
     * @param DateTimeImmutable $expiresAt
     *
     * @return InventoryReservation
     */
    public function setExpiresAt(DateTimeImmutable $expiresAt): InventoryReservation
    {
        $this->expiresAt = $expiresAt;

        return $this;
    }

    /**
     * @return null|DateTimeImmutable
     */
    public function getConfirmedAt(): ?DateTimeImmutable
    {
        return $this->confirmedAt;
    }

    /**
     * @param null|DateTimeImmutable $confirmedAt
     *
     * @return InventoryReservation
     */
    public function setConfirmedAt(?DateTimeImmutable $confirmedAt): InventoryReservation
    {
        $this->confirmedAt = $confirmedAt;

        return $this;
    }

    /**
     * @return null|DateTimeImmutable
     */
    public function getReleasedAt(): ?DateTimeImmutable
    {
        return $this->releasedAt;
    }

    /**
     * @param null|DateTimeImmutable $releasedAt
     *
     * @return InventoryReservation
     */
    public function setReleasedAt(?DateTimeImmutable $releasedAt): InventoryReservation
    {
        $this->releasedAt = $releasedAt;

        return $this;
    }
}