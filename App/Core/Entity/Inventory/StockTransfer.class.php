<?php

declare(strict_types=1);

class StockTransfer extends Entity implements TimestampableInterface
{
    use EntityTimestampableTrait;

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'st_transfer_id', type: FieldType::INT)]
    private int $id;

    private int $stockEventId;
    private int $destinationWarehouseId;
    private StockTransferStatus $transferStatus = StockTransferStatus::PENDING;
    private ?StockTransferReason $transferReason = null;
    private ?string $carrier = null;
    private ?string $trackingNumber = null;
    private ?DateTimeImmutable $shippedAt = null;
    private ?DateTimeImmutable $expectedArrivalDate = null;
    private ?DateTimeImmutable $receivedAt = null;
    private ?int $receivedBy = null;
    private ?string $discrepancyNotes = null;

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
     * @return StockTransfer
     */
    public function setId(int $id): StockTransfer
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
     * @return StockTransfer
     */
    public function setStockEventId(int $stockEventId): StockTransfer
    {
        $this->stockEventId = $stockEventId;

        return $this;
    }

    /**
     * @return int
     */
    public function getDestinationWarehouseId(): int
    {
        return $this->destinationWarehouseId;
    }

    /**
     * @param int $destinationWarehouseId
     *
     * @return StockTransfer
     */
    public function setDestinationWarehouseId(int $destinationWarehouseId): StockTransfer
    {
        $this->destinationWarehouseId = $destinationWarehouseId;

        return $this;
    }

    /**
     * @return StockTransferStatus
     */
    public function getTransferStatus(): StockTransferStatus
    {
        return $this->transferStatus;
    }

    /**
     * @param StockTransferStatus $transferStatus
     *
     * @return StockTransfer
     */
    public function setTransferStatus(StockTransferStatus $transferStatus): StockTransfer
    {
        $this->transferStatus = $transferStatus;

        return $this;
    }

    /**
     * @return null|StockTransferReason
     */
    public function getTransferReason(): ?StockTransferReason
    {
        return $this->transferReason;
    }

    /**
     * @param null|StockTransferReason $transferReason
     *
     * @return StockTransfer
     */
    public function setTransferReason(?StockTransferReason $transferReason): StockTransfer
    {
        $this->transferReason = $transferReason;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getCarrier(): ?string
    {
        return $this->carrier;
    }

    /**
     * @param null|string $carrier
     *
     * @return StockTransfer
     */
    public function setCarrier(?string $carrier): StockTransfer
    {
        $this->carrier = $carrier;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getTrackingNumber(): ?string
    {
        return $this->trackingNumber;
    }

    /**
     * @param null|string $trackingNumber
     *
     * @return StockTransfer
     */
    public function setTrackingNumber(?string $trackingNumber): StockTransfer
    {
        $this->trackingNumber = $trackingNumber;

        return $this;
    }

    /**
     * @return null|DateTimeImmutable
     */
    public function getShippedAt(): ?DateTimeImmutable
    {
        return $this->shippedAt;
    }

    /**
     * @param null|DateTimeImmutable $shippedAt
     *
     * @return StockTransfer
     */
    public function setShippedAt(?DateTimeImmutable $shippedAt): StockTransfer
    {
        $this->shippedAt = $shippedAt;

        return $this;
    }

    /**
     * @return null|DateTimeImmutable
     */
    public function getExpectedArrivalDate(): ?DateTimeImmutable
    {
        return $this->expectedArrivalDate;
    }

    /**
     * @param null|DateTimeImmutable $expectedArrivalDate
     *
     * @return StockTransfer
     */
    public function setExpectedArrivalDate(?DateTimeImmutable $expectedArrivalDate): StockTransfer
    {
        $this->expectedArrivalDate = $expectedArrivalDate;

        return $this;
    }

    /**
     * @return null|DateTimeImmutable
     */
    public function getReceivedAt(): ?DateTimeImmutable
    {
        return $this->receivedAt;
    }

    /**
     * @param null|DateTimeImmutable $receivedAt
     *
     * @return StockTransfer
     */
    public function setReceivedAt(?DateTimeImmutable $receivedAt): StockTransfer
    {
        $this->receivedAt = $receivedAt;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getReceivedBy(): ?int
    {
        return $this->receivedBy;
    }

    /**
     * @param null|int $receivedBy
     *
     * @return StockTransfer
     */
    public function setReceivedBy(?int $receivedBy): StockTransfer
    {
        $this->receivedBy = $receivedBy;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getDiscrepancyNotes(): ?string
    {
        return $this->discrepancyNotes;
    }

    /**
     * @param null|string $discrepancyNotes
     *
     * @return StockTransfer
     */
    public function setDiscrepancyNotes(?string $discrepancyNotes): StockTransfer
    {
        $this->discrepancyNotes = $discrepancyNotes;

        return $this;
    }
}