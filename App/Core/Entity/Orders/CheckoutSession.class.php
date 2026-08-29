<?php

declare(strict_types=1);
class CheckoutSession extends Entity implements TimestampableInterface
{
    use EntityTimestampableTrait;

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private string $sessionId;
    private int $userId;
    private int $orderId;
    private int $currentStep;
    private bool $completed = false;
    private bool $abandoned = false;
    private DateTimeImmutable $abandonedAt;
    private array $sessionData;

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
     * @return CheckoutSession
     */
    public function setId(int $id): CheckoutSession
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @return string
     */
    public function getSessionId(): string
    {
        return $this->sessionId;
    }

    /**
     * @param string $sessionId
     *
     * @return CheckoutSession
     */
    public function setSessionId(string $sessionId): CheckoutSession
    {
        $this->sessionId = $sessionId;

        return $this;
    }

    /**
     * @return int
     */
    public function getUserId(): int
    {
        return $this->userId;
    }

    /**
     * @param int $userId
     *
     * @return CheckoutSession
     */
    public function setUserId(int $userId): CheckoutSession
    {
        $this->userId = $userId;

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
     * @return CheckoutSession
     */
    public function setOrderId(int $orderId): CheckoutSession
    {
        $this->orderId = $orderId;

        return $this;
    }

    /**
     * @return int
     */
    public function getCurrentStep(): int
    {
        return $this->currentStep;
    }

    /**
     * @param int $currentStep
     *
     * @return CheckoutSession
     */
    public function setCurrentStep(int $currentStep): CheckoutSession
    {
        $this->currentStep = $currentStep;

        return $this;
    }

    /**
     * @return bool
     */
    public function getCompleted(): bool
    {
        return $this->completed;
    }

    /**
     * @param bool $completed
     *
     * @return CheckoutSession
     */
    public function setCompleted(bool $completed): CheckoutSession
    {
        $this->completed = $completed;

        return $this;
    }

    /**
     * @return bool
     */
    public function getAbandoned(): bool
    {
        return $this->abandoned;
    }

    /**
     * @param bool $abandoned
     *
     * @return CheckoutSession
     */
    public function setAbandoned(bool $abandoned): CheckoutSession
    {
        $this->abandoned = $abandoned;

        return $this;
    }

    /**
     * @return DateTimeImmutable
     */
    public function getAbandonedAt(): DateTimeImmutable
    {
        return $this->abandonedAt;
    }

    /**
     * @param DateTimeImmutable $abandonedAt
     *
     * @return CheckoutSession
     */
    public function setAbandonedAt(DateTimeImmutable $abandonedAt): CheckoutSession
    {
        $this->abandonedAt = $abandonedAt;

        return $this;
    }

    /**
     * @return array
     */
    public function getSessionData(): array
    {
        return $this->sessionData;
    }

    /**
     * @param array $sessionData
     *
     * @return CheckoutSession
     */
    public function setSessionData(array $sessionData): CheckoutSession
    {
        $this->sessionData = $sessionData;

        return $this;
    }
}