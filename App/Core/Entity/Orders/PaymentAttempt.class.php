<?php

declare(strict_types=1);

use Brick\Money\Money;

class PaymentAttempt extends Entity implements TimestampableInterface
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

    // Stripe references
    private string $paymentIntentId;
    private ?string $paymentMethodId = null;
    private ?string $clientSecret = null;

    // Payment details
    private Money $amount;
    private string $currency = 'EUR';
    private PaymentAttemptStatus $status = PaymentAttemptStatus::CREATED;

    // Error handling
    private ?string $errorCode = null;
    private ?string $errorMessage = null;
    private ?string $errorType = null;
    private ?array $stripeResponse = null;
    private ?DateTimeImmutable $completedAt = null;

    public function __construct(
        EntityDependenciesFactoryInterface $dependencies,
        string $currency = 'EUR',
        array $tableAlias = [],
        array $tableMap = [],
    ) {
        $this->currency = $currency;
        $this->amount = Money::zero($currency);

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
     * @return PaymentAttempt
     */
    public function setId(int $id): PaymentAttempt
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
     * @return PaymentAttempt
     */
    public function setOrderId(int $orderId): PaymentAttempt
    {
        $this->orderId = $orderId;

        return $this;
    }

    /**
     * @return string
     */
    public function getPaymentIntentId(): string
    {
        return $this->paymentIntentId;
    }

    /**
     * @param string $paymentIntentId
     *
     * @return PaymentAttempt
     */
    public function setPaymentIntentId(string $paymentIntentId): PaymentAttempt
    {
        $this->paymentIntentId = $paymentIntentId;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getPaymentMethodId(): ?string
    {
        return $this->paymentMethodId;
    }

    /**
     * @param null|string $paymentMethodId
     *
     * @return PaymentAttempt
     */
    public function setPaymentMethodId(?string $paymentMethodId): PaymentAttempt
    {
        $this->paymentMethodId = $paymentMethodId;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getClientSecret(): ?string
    {
        return $this->clientSecret;
    }

    /**
     * @param null|string $clientSecret
     *
     * @return PaymentAttempt
     */
    public function setClientSecret(?string $clientSecret): PaymentAttempt
    {
        $this->clientSecret = $clientSecret;

        return $this;
    }

    /**
     * @return Money
     */
    public function getAmount(): Money
    {
        return $this->amount;
    }

    /**
     * @param Money $amount
     *
     * @return PaymentAttempt
     */
    public function setAmount(Money $amount): PaymentAttempt
    {
        $this->amount = $amount;

        return $this;
    }

    /**
     * @return string
     */
    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * @param string $currency
     *
     * @return PaymentAttempt
     */
    public function setCurrency(string $currency): PaymentAttempt
    {
        $this->currency = $currency;

        return $this;
    }

    /**
     * @return PaymentAttemptStatus
     */
    public function getStatus(): PaymentAttemptStatus
    {
        return $this->status;
    }

    /**
     * @param PaymentAttemptStatus $status
     *
     * @return PaymentAttempt
     */
    public function setStatus(PaymentAttemptStatus $status): PaymentAttempt
    {
        $this->status = $status;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    /**
     * @param null|string $errorCode
     *
     * @return PaymentAttempt
     */
    public function setErrorCode(?string $errorCode): PaymentAttempt
    {
        $this->errorCode = $errorCode;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    /**
     * @param null|string $errorMessage
     *
     * @return PaymentAttempt
     */
    public function setErrorMessage(?string $errorMessage): PaymentAttempt
    {
        $this->errorMessage = $errorMessage;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getErrorType(): ?string
    {
        return $this->errorType;
    }

    /**
     * @param null|string $errorType
     *
     * @return PaymentAttempt
     */
    public function setErrorType(?string $errorType): PaymentAttempt
    {
        $this->errorType = $errorType;

        return $this;
    }

    /**
     * @return null|array
     */
    public function getStripeResponse(): ?array
    {
        return $this->stripeResponse;
    }

    /**
     * @param null|array $stripeResponse
     *
     * @return PaymentAttempt
     */
    public function setStripeResponse(?array $stripeResponse): PaymentAttempt
    {
        $this->stripeResponse = $stripeResponse;

        return $this;
    }

    /**
     * @return null|DateTimeImmutable
     */
    public function getCompletedAt(): ?DateTimeImmutable
    {
        return $this->completedAt;
    }

    /**
     * @param null|DateTimeImmutable $completedAt
     *
     * @return PaymentAttempt
     */
    public function setCompletedAt(?DateTimeImmutable $completedAt): PaymentAttempt
    {
        $this->completedAt = $completedAt;

        return $this;
    }
}
