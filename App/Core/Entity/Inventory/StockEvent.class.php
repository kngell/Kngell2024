<?php

declare(strict_types=1);

final class StockEvent extends Entity implements TimestampableInterface
{
    use EntityTimestampableTrait;

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private StockEventType $eventType;
    private ?StockReferenceType $stockReferenceType = null;
    private ?string $referenceNumber = null;
    private int $warehouseId;
    private ?int $performedBy = null;
    private DateTimeImmutable $occurredAt;
    private ?string $notes = null;
    private ?array $metadata = null;
    private StockEventStatus $eventStatus = StockEventStatus::DRAFT;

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
     * @return StockEvent
     */
    public function setId(int $id): StockEvent
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @return StockEventType
     */
    public function getEventType(): StockEventType
    {
        return $this->eventType;
    }

    /**
     * @param StockEventType $eventType
     *
     * @return StockEvent
     */
    public function setEventType(StockEventType $eventType): StockEvent
    {
        $this->eventType = $eventType;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getReferenceNumber(): ?string
    {
        return $this->referenceNumber;
    }

    /**
     * @param null|string $referenceNumber
     *
     * @return StockEvent
     */
    public function setReferenceNumber(?string $referenceNumber): StockEvent
    {
        $this->referenceNumber = $referenceNumber;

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
     * @return StockEvent
     */
    public function setWarehouseId(int $warehouseId): StockEvent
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
     * @return StockEvent
     */
    public function setPerformedBy(?int $performedBy): StockEvent
    {
        $this->performedBy = $performedBy;

        return $this;
    }

    /**
     * @return DateTimeImmutable
     */
    public function getOccurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }

    /**
     * @param DateTimeImmutable $occurredAt
     *
     * @return StockEvent
     */
    public function setOccurredAt(DateTimeImmutable $occurredAt): StockEvent
    {
        $this->occurredAt = $occurredAt;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getNotes(): ?string
    {
        return $this->notes;
    }

    /**
     * @param null|string $notes
     *
     * @return StockEvent
     */
    public function setNotes(?string $notes): StockEvent
    {
        $this->notes = $notes;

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
     * @return StockEvent
     */
    public function setMetadata(?array $metadata): StockEvent
    {
        $this->metadata = $metadata;

        return $this;
    }

    /**
     * @return StockEventStatus
     */
    public function getEventStatus(): StockEventStatus
    {
        return $this->eventStatus;
    }

    /**
     * @param StockEventStatus $eventStatus
     *
     * @return StockEvent
     */
    public function setEventStatus(StockEventStatus $eventStatus): StockEvent
    {
        $this->eventStatus = $eventStatus;

        return $this;
    }

    /**
     * @return null|StockReferenceType
     */
    public function getStockReferenceType(): ?StockReferenceType
    {
        return $this->stockReferenceType;
    }

    /**
     * @param null|StockReferenceType $stockReferenceType
     *
     * @return StockEvent
     */
    public function setStockReferenceType(?StockReferenceType $stockReferenceType): StockEvent
    {
        $this->stockReferenceType = $stockReferenceType;

        return $this;
    }
}