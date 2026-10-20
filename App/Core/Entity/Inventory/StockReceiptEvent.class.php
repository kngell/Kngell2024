<?php

declare(strict_types=1);

final class StockReceiptEvent extends Entity implements TimestampableInterface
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
        'stock_receipt' => [
            'class' => StockReceipt::class,
            'type' => 'one-to-one',
            'collection' => false,
            'foreign_key' => 'stock_event_id',
            'property' => 'stockReceipt',
        ],
        'stock_movement' => [
            'class' => StockMovementShow::class,
            'type' => 'one-to-many',
            'collection' => true,
            'foreign_key' => 'stock_event_id',
            'property' => 'movements',
        ],
    ];

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private StockEventType $eventType;
    private ?StockReferenceType $referenceType = null;
    private ?string $referenceNumber = null;
    private WarehouseShow $warehouse;
    private ?StockReceipt $stockReceipt = null;
    private ?User $performedBy = null;
    private DateTimeImmutable $occurredAt;
    private ?string $notes = null;
    private ?array $metadata = null;
    private StockEventStatus $eventStatus = StockEventStatus::DRAFT;

    /** @var StockMovementShow[] */
    private array $movements = [];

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
     * @return StockReceiptEvent
     */
    public function setId(int $id): StockReceiptEvent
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
     * @return StockReceiptEvent
     */
    public function setEventType(StockEventType $eventType): StockReceiptEvent
    {
        $this->eventType = $eventType;

        return $this;
    }

    /**
     * @return null|StockReferenceType
     */
    public function getReferenceType(): ?StockReferenceType
    {
        return $this->referenceType;
    }

    /**
     * @param null|StockReferenceType $referenceType
     *
     * @return StockReceiptEvent
     */
    public function setReferenceType(?StockReferenceType $referenceType): StockReceiptEvent
    {
        $this->referenceType = $referenceType;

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
     * @return StockReceiptEvent
     */
    public function setReferenceNumber(?string $referenceNumber): StockReceiptEvent
    {
        $this->referenceNumber = $referenceNumber;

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
     * @return StockReceiptEvent
     */
    public function setWarehouse(WarehouseShow $warehouse): StockReceiptEvent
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
     * @return StockReceiptEvent
     */
    public function setPerformedBy(?User $performedBy): StockReceiptEvent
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
     * @return StockReceiptEvent
     */
    public function setOccurredAt(DateTimeImmutable $occurredAt): StockReceiptEvent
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
     * @return StockReceiptEvent
     */
    public function setNotes(?string $notes): StockReceiptEvent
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
     * @return StockReceiptEvent
     */
    public function setMetadata(?array $metadata): StockReceiptEvent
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
     * @return StockReceiptEvent
     */
    public function setEventStatus(StockEventStatus $eventStatus): StockReceiptEvent
    {
        $this->eventStatus = $eventStatus;

        return $this;
    }

    /**
     * @return array
     */
    public function getMovements(): array
    {
        return $this->movements;
    }

    /**
     * @param array $movements
     *
     * @return StockReceiptEvent
     */
    public function setMovements(array $movements): StockReceiptEvent
    {
        $this->movements = $movements;

        return $this;
    }

    /**
     * @return null|StockReceipt
     */
    public function getStockReceipt(): ?StockReceipt
    {
        return $this->stockReceipt;
    }

    /**
     * @param null|StockReceipt $stockReceipt
     *
     * @return StockReceiptEvent
     */
    public function setStockReceipt(?StockReceipt $stockReceipt): StockReceiptEvent
    {
        $this->stockReceipt = $stockReceipt;

        return $this;
    }
}