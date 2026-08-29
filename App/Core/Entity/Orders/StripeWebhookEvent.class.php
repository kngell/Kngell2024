<?php

declare(strict_types=1);

class StripeWebhookEvent extends Entity implements TimestampableInterface
{
    use EntityTimestampableTrait;

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private string $eventId;
    private string $eventType;
    private string $objectType;
    private string $objectId;
    private int $orderId;
    private array $payload;
    private bool $processed = false;
    private DateTimeImmutable $processedAt;
    private string $processingError;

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
     * @return StripeWebhookEvent
     */
    public function setId(int $id): StripeWebhookEvent
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @return string
     */
    public function getEventId(): string
    {
        return $this->eventId;
    }

    /**
     * @param string $eventId
     *
     * @return StripeWebhookEvent
     */
    public function setEventId(string $eventId): StripeWebhookEvent
    {
        $this->eventId = $eventId;

        return $this;
    }

    /**
     * @return string
     */
    public function getEventType(): string
    {
        return $this->eventType;
    }

    /**
     * @param string $eventType
     *
     * @return StripeWebhookEvent
     */
    public function setEventType(string $eventType): StripeWebhookEvent
    {
        $this->eventType = $eventType;

        return $this;
    }

    /**
     * @return string
     */
    public function getObjectType(): string
    {
        return $this->objectType;
    }

    /**
     * @param string $objectType
     *
     * @return StripeWebhookEvent
     */
    public function setObjectType(string $objectType): StripeWebhookEvent
    {
        $this->objectType = $objectType;

        return $this;
    }

    /**
     * @return string
     */
    public function getObjectId(): string
    {
        return $this->objectId;
    }

    /**
     * @param string $objectId
     *
     * @return StripeWebhookEvent
     */
    public function setObjectId(string $objectId): StripeWebhookEvent
    {
        $this->objectId = $objectId;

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
     * @return StripeWebhookEvent
     */
    public function setOrderId(int $orderId): StripeWebhookEvent
    {
        $this->orderId = $orderId;

        return $this;
    }

    /**
     * @return array
     */
    public function getPayload(): array
    {
        return $this->payload;
    }

    /**
     * @param array $payload
     *
     * @return StripeWebhookEvent
     */
    public function setPayload(array $payload): StripeWebhookEvent
    {
        $this->payload = $payload;

        return $this;
    }

    /**
     * @return bool
     */
    public function getProcessed(): bool
    {
        return $this->processed;
    }

    /**
     * @param bool $processed
     *
     * @return StripeWebhookEvent
     */
    public function setProcessed(bool $processed): StripeWebhookEvent
    {
        $this->processed = $processed;

        return $this;
    }

    /**
     * @return DateTimeImmutable
     */
    public function getProcessedAt(): DateTimeImmutable
    {
        return $this->processedAt;
    }

    /**
     * @param DateTimeImmutable $processedAt
     *
     * @return StripeWebhookEvent
     */
    public function setProcessedAt(DateTimeImmutable $processedAt): StripeWebhookEvent
    {
        $this->processedAt = $processedAt;

        return $this;
    }

    /**
     * @return string
     */
    public function getProcessingError(): string
    {
        return $this->processingError;
    }

    /**
     * @param string $processingError
     *
     * @return StripeWebhookEvent
     */
    public function setProcessingError(string $processingError): StripeWebhookEvent
    {
        $this->processingError = $processingError;

        return $this;
    }
}