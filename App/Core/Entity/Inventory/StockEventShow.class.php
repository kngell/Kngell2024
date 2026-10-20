<?php

declare(strict_types=1);

final class StockEventShow extends Entity implements TimestampableInterface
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
        'stock_movement' => [
            'class' => StockMovementShow::class,
            'type' => 'one-to-many',
            'collection' => true,
            'foreign_key' => 'stock_event_id',
            'property' => 'movements',
        ],
        'stock_receipt' => [
            'class' => StockReceipt::class,
            'type' => 'one-to-one',
            'collection' => false,
            'foreign_key' => 'stock_event_id',
            'property' => 'stockReceipt',
        ],
    ];

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private StockEventType $stockEventType;
    private ?StockReferenceType $stockReferenceType = null;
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
     * @return StockEventShow
     */
    public function setId(int $id): StockEventShow
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @return StockEventType
     */
    public function getStockEventType(): StockEventType
    {
        return $this->stockEventType;
    }

    /**
     * @param StockEventType $stockEventType
     *
     * @return StockEventShow
     */
    public function setStockEventType(StockEventType $stockEventType): StockEventShow
    {
        $this->stockEventType = $stockEventType;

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
     * @return StockEventShow
     */
    public function setStockReferenceType(?StockReferenceType $stockReferenceType): StockEventShow
    {
        $this->stockReferenceType = $stockReferenceType;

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
     * @return StockEventShow
     */
    public function setReferenceNumber(?string $referenceNumber): StockEventShow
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
     * @return StockEventShow
     */
    public function setWarehouse(WarehouseShow $warehouse): StockEventShow
    {
        $this->warehouse = $warehouse;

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
     * @return StockEventShow
     */
    public function setStockReceipt(?StockReceipt $stockReceipt): StockEventShow
    {
        $this->stockReceipt = $stockReceipt;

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
     * @return StockEventShow
     */
    public function setPerformedBy(?User $performedBy): StockEventShow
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
     * @return StockEventShow
     */
    public function setOccurredAt(DateTimeImmutable $occurredAt): StockEventShow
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
     * @return StockEventShow
     */
    public function setNotes(?string $notes): StockEventShow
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
     * @return StockEventShow
     */
    public function setMetadata(?array $metadata): StockEventShow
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
     * @return StockEventShow
     */
    public function setEventStatus(StockEventStatus $eventStatus): StockEventShow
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
     * @return StockEventShow
     */
    public function setMovements(array $movements): StockEventShow
    {
        $this->movements = $movements;

        return $this;
    }
}