<?php

declare(strict_types=1);

class OrderStatusHistory extends Entity implements TimestampableInterface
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
    private ?OrderStatus $statusFrom = null;
    private OrderStatus $statusTo;
    private ?string $reason = null;
    private ?int $changedByUserId = null;
    private bool $changedBySystem = false;
    private ?array $metadata = null;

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
     * @return OrderStatusHistory
     */
    public function setId(int $id): OrderStatusHistory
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
     * @return OrderStatusHistory
     */
    public function setOrderId(int $orderId): OrderStatusHistory
    {
        $this->orderId = $orderId;

        return $this;
    }

    /**
     * @return null|OrderStatus
     */
    public function getStatusFrom(): ?OrderStatus
    {
        return $this->statusFrom;
    }

    /**
     * @param null|OrderStatus $statusFrom
     *
     * @return OrderStatusHistory
     */
    public function setStatusFrom(?OrderStatus $statusFrom): OrderStatusHistory
    {
        $this->statusFrom = $statusFrom;

        return $this;
    }

    /**
     * @return OrderStatus
     */
    public function getStatusTo(): OrderStatus
    {
        return $this->statusTo;
    }

    /**
     * @param OrderStatus $statusTo
     *
     * @return OrderStatusHistory
     */
    public function setStatusTo(OrderStatus $statusTo): OrderStatusHistory
    {
        $this->statusTo = $statusTo;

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
     * @return OrderStatusHistory
     */
    public function setReason(?string $reason): OrderStatusHistory
    {
        $this->reason = $reason;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getChangedByUserId(): ?int
    {
        return $this->changedByUserId;
    }

    /**
     * @param null|int $changedByUserId
     *
     * @return OrderStatusHistory
     */
    public function setChangedByUserId(?int $changedByUserId): OrderStatusHistory
    {
        $this->changedByUserId = $changedByUserId;

        return $this;
    }

    /**
     * @return bool
     */
    public function getChangedBySystem(): bool
    {
        return $this->changedBySystem;
    }

    /**
     * @param bool $changedBySystem
     *
     * @return OrderStatusHistory
     */
    public function setChangedBySystem(bool $changedBySystem): OrderStatusHistory
    {
        $this->changedBySystem = $changedBySystem;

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
     * @return OrderStatusHistory
     */
    public function setMetadata(?array $metadata): OrderStatusHistory
    {
        $this->metadata = $metadata;

        return $this;
    }
}