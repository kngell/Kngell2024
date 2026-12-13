<?php

declare(strict_types=1);

class StockItemEvent extends Entity implements TimestampableInterface
{
    use EntityTimestampableTrait;

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private int $stockItemId;
    private ?StockLifecycleStatus $fromStatus = null;
    private StockLifecycleStatus $toStatus;
    private int $quantity;
    private DateTimeImmutable $occurredAt;
    private ?int $causedById = null;
    private string $causedByType;
    private ?string $note = null;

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
     * @return StockItemEvent
     */
    public function setId(int $id): StockItemEvent
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @return int
     */
    public function getStockItemId(): int
    {
        return $this->stockItemId;
    }

    /**
     * @param int $stockItemId
     *
     * @return StockItemEvent
     */
    public function setStockItemId(int $stockItemId): StockItemEvent
    {
        $this->stockItemId = $stockItemId;

        return $this;
    }

    /**
     * @return null|StockLifecycleStatus
     */
    public function getFromStatus(): ?StockLifecycleStatus
    {
        return $this->fromStatus;
    }

    /**
     * @param null|StockLifecycleStatus $fromStatus
     *
     * @return StockItemEvent
     */
    public function setFromStatus(?StockLifecycleStatus $fromStatus): StockItemEvent
    {
        $this->fromStatus = $fromStatus;

        return $this;
    }

    /**
     * @return StockLifecycleStatus
     */
    public function getToStatus(): StockLifecycleStatus
    {
        return $this->toStatus;
    }

    /**
     * @param StockLifecycleStatus $toStatus
     *
     * @return StockItemEvent
     */
    public function setToStatus(StockLifecycleStatus $toStatus): StockItemEvent
    {
        $this->toStatus = $toStatus;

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
     * @return StockItemEvent
     */
    public function setQuantity(int $quantity): StockItemEvent
    {
        $this->quantity = $quantity;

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
     * @return StockItemEvent
     */
    public function setOccurredAt(DateTimeImmutable $occurredAt): StockItemEvent
    {
        $this->occurredAt = $occurredAt;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getCausedById(): ?int
    {
        return $this->causedById;
    }

    /**
     * @param null|int $causedById
     *
     * @return StockItemEvent
     */
    public function setCausedById(?int $causedById): StockItemEvent
    {
        $this->causedById = $causedById;

        return $this;
    }

    /**
     * @return string
     */
    public function getCausedByType(): string
    {
        return $this->causedByType;
    }

    /**
     * @param string $causedByType
     *
     * @return StockItemEvent
     */
    public function setCausedByType(string $causedByType): StockItemEvent
    {
        $this->causedByType = $causedByType;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getNote(): ?string
    {
        return $this->note;
    }

    /**
     * @param null|string $note
     *
     * @return StockItemEvent
     */
    public function setNote(?string $note): StockItemEvent
    {
        $this->note = $note;

        return $this;
    }
}