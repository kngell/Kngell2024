<?php

declare(strict_types=1);

use Brick\Money\Money;

class Orders extends Entity implements TimestampableInterface, SoftDeletableInterface
{
    use EntityTimestampableTrait;
    use SoftDeletableTrait;

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private int $userId;
    private string $orderNumber;
    private OrderStatus $orderStatus = OrderStatus::DRAFT;

    // Financials - NEVER nullable
    private Money $orderSubtotal;
    private Money $taxAmount;  // ✅ Fixed typo: was "taxAmout"
    private Money $shippingAmount;
    private Money $discountAmount;
    private Money $totalAmount;
    private string $currency = 'EUR';

    // Customer Info - NEVER nullable (denormalized snapshot)
    private string $customerEmail;
    private ?string $customerPhone = null;          // ✅ Made nullable
    private ?string $customerFirstName = null;      // ✅ Made nullable
    private ?string $customerLastName = null;       // ✅ Made nullable

    // Addresses - NULLABLE (user might not have saved address)
    private ?int $shippingAddressId = null;         // ✅ Made nullable
    private ?int $billingAddressId = null;          // ✅ Made nullable

    // Shipping - NULLABLE until order is shipped
    private ?string $shippingMethodCode = null;     // ✅ Made nullable
    private ?string $shippingCarrier = null;        // ✅ Made nullable
    private ?string $trackingNumber = null;         // ✅ Made nullable
    private ?DateTimeImmutable $shippedAt = null;   // ✅ Made nullable

    // Payment - NULLABLE until payment is processed
    private PaymentMethod $paymentMethod = PaymentMethod::CARD; // ✅ Should have default?
    private ?string $paymentIntentId = null;        // ✅ Made nullable
    private ?string $paymentMethodId = null;        // ✅ Made nullable
    private PaymentStatus $paymentStatus = PaymentStatus::PENDING;
    private ?DateTimeImmutable $paidAt = null;      // ✅ Made nullable
    private ?DateTimeImmutable $failedAt = null;    // ✅ Made nullable

    // Gift options
    private bool $isGift = false;
    private ?string $giftMessage = null;

    // Audit & Metadata - NULLABLE
    private ?string $ipAddress = null;              // ✅ Made nullable
    private ?string $userAgent = null;              // ✅ Made nullable
    private ?string $checkoutSessionId = null;      // ✅ Made nullable
    private ?string $notes = null;                  // ✅ Made nullable

    public function __construct(
        EntityDependenciesFactoryInterface $dependencies,
        array $tableAlias = [],
        array $tableMap = [],
        string $currency = 'EUR',
    ) {
        $this->currency = $currency;
        $this->orderSubtotal = Money::zero($currency);
        $this->taxAmount = Money::zero($currency);      // ✅ Fixed typo
        $this->shippingAmount = Money::zero($currency);
        $this->discountAmount = Money::zero($currency);
        $this->totalAmount = Money::zero($currency);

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
     * @return Orders
     */
    public function setId(int $id): Orders
    {
        $this->id = $id;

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
     * @return Orders
     */
    public function setUserId(int $userId): Orders
    {
        $this->userId = $userId;

        return $this;
    }

    /**
     * @return string
     */
    public function getOrderNumber(): string
    {
        return $this->orderNumber;
    }

    /**
     * @param string $orderNumber
     *
     * @return Orders
     */
    public function setOrderNumber(string $orderNumber): Orders
    {
        $this->orderNumber = $orderNumber;

        return $this;
    }

    /**
     * @return Money
     */
    public function getTaxAmount(): Money
    {
        return $this->taxAmount;
    }

    /**
     * @param Money $taxAmount
     *
     * @return Orders
     */
    public function setTaxAmount(Money $taxAmount): Orders
    {
        $this->taxAmount = $taxAmount;

        return $this;
    }

    /**
     * @return Money
     */
    public function getShippingAmount(): Money
    {
        return $this->shippingAmount;
    }

    /**
     * @param Money $shippingAmount
     *
     * @return Orders
     */
    public function setShippingAmount(Money $shippingAmount): Orders
    {
        $this->shippingAmount = $shippingAmount;

        return $this;
    }

    /**
     * @return Money
     */
    public function getDiscountAmount(): Money
    {
        return $this->discountAmount;
    }

    /**
     * @param Money $discountAmount
     *
     * @return Orders
     */
    public function setDiscountAmount(Money $discountAmount): Orders
    {
        $this->discountAmount = $discountAmount;

        return $this;
    }

    /**
     * @return Money
     */
    public function getTotalAmount(): Money
    {
        return $this->totalAmount;
    }

    /**
     * @param Money $totalAmount
     *
     * @return Orders
     */
    public function setTotalAmount(Money $totalAmount): Orders
    {
        $this->totalAmount = $totalAmount;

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
     * @return Orders
     */
    public function setCurrency(string $currency): Orders
    {
        $this->currency = $currency;

        return $this;
    }

    /**
     * @return string
     */
    public function getCustomerEmail(): string
    {
        return $this->customerEmail;
    }

    /**
     * @param string $customerEmail
     *
     * @return Orders
     */
    public function setCustomerEmail(string $customerEmail): Orders
    {
        $this->customerEmail = $customerEmail;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getCustomerPhone(): ?string
    {
        return $this->customerPhone;
    }

    /**
     * @param null|string $customerPhone
     *
     * @return Orders
     */
    public function setCustomerPhone(?string $customerPhone): Orders
    {
        $this->customerPhone = $customerPhone;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getCustomerFirstName(): ?string
    {
        return $this->customerFirstName;
    }

    /**
     * @param null|string $customerFirstName
     *
     * @return Orders
     */
    public function setCustomerFirstName(?string $customerFirstName): Orders
    {
        $this->customerFirstName = $customerFirstName;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getCustomerLastName(): ?string
    {
        return $this->customerLastName;
    }

    /**
     * @param null|string $customerLastName
     *
     * @return Orders
     */
    public function setCustomerLastName(?string $customerLastName): Orders
    {
        $this->customerLastName = $customerLastName;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getShippingAddressId(): ?int
    {
        return $this->shippingAddressId;
    }

    /**
     * @param null|int $shippingAddressId
     *
     * @return Orders
     */
    public function setShippingAddressId(?int $shippingAddressId): Orders
    {
        $this->shippingAddressId = $shippingAddressId;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getBillingAddressId(): ?int
    {
        return $this->billingAddressId;
    }

    /**
     * @param null|int $billingAddressId
     *
     * @return Orders
     */
    public function setBillingAddressId(?int $billingAddressId): Orders
    {
        $this->billingAddressId = $billingAddressId;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getShippingMethodCode(): ?string
    {
        return $this->shippingMethodCode;
    }

    /**
     * @param null|string $shippingMethodCode
     *
     * @return Orders
     */
    public function setShippingMethodCode(?string $shippingMethodCode): Orders
    {
        $this->shippingMethodCode = $shippingMethodCode;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getShippingCarrier(): ?string
    {
        return $this->shippingCarrier;
    }

    /**
     * @param null|string $shippingCarrier
     *
     * @return Orders
     */
    public function setShippingCarrier(?string $shippingCarrier): Orders
    {
        $this->shippingCarrier = $shippingCarrier;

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
     * @return Orders
     */
    public function setTrackingNumber(?string $trackingNumber): Orders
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
     * @return Orders
     */
    public function setShippedAt(?DateTimeImmutable $shippedAt): Orders
    {
        $this->shippedAt = $shippedAt;

        return $this;
    }

    /**
     * @return PaymentMethod
     */
    public function getPaymentMethod(): PaymentMethod
    {
        return $this->paymentMethod;
    }

    /**
     * @param PaymentMethod $paymentMethod
     *
     * @return Orders
     */
    public function setPaymentMethod(PaymentMethod $paymentMethod): Orders
    {
        $this->paymentMethod = $paymentMethod;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getPaymentIntentId(): ?string
    {
        return $this->paymentIntentId;
    }

    /**
     * @param null|string $paymentIntentId
     *
     * @return Orders
     */
    public function setPaymentIntentId(?string $paymentIntentId): Orders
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
     * @return Orders
     */
    public function setPaymentMethodId(?string $paymentMethodId): Orders
    {
        $this->paymentMethodId = $paymentMethodId;

        return $this;
    }

    /**
     * @return PaymentStatus
     */
    public function getPaymentStatus(): PaymentStatus
    {
        return $this->paymentStatus;
    }

    /**
     * @param PaymentStatus $paymentStatus
     *
     * @return Orders
     */
    public function setPaymentStatus(PaymentStatus $paymentStatus): Orders
    {
        $this->paymentStatus = $paymentStatus;

        return $this;
    }

    /**
     * @return null|DateTimeImmutable
     */
    public function getPaidAt(): ?DateTimeImmutable
    {
        return $this->paidAt;
    }

    /**
     * @param null|DateTimeImmutable $paidAt
     *
     * @return Orders
     */
    public function setPaidAt(?DateTimeImmutable $paidAt): Orders
    {
        $this->paidAt = $paidAt;

        return $this;
    }

    /**
     * @return null|DateTimeImmutable
     */
    public function getFailedAt(): ?DateTimeImmutable
    {
        return $this->failedAt;
    }

    /**
     * @param null|DateTimeImmutable $failedAt
     *
     * @return Orders
     */
    public function setFailedAt(?DateTimeImmutable $failedAt): Orders
    {
        $this->failedAt = $failedAt;

        return $this;
    }

    /**
     * @return bool
     */
    public function getIsGift(): bool
    {
        return $this->isGift;
    }

    /**
     * @param bool $isGift
     *
     * @return Orders
     */
    public function setIsGift(bool $isGift): Orders
    {
        $this->isGift = $isGift;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getGiftMessage(): ?string
    {
        return $this->giftMessage;
    }

    /**
     * @param null|string $giftMessage
     *
     * @return Orders
     */
    public function setGiftMessage(?string $giftMessage): Orders
    {
        $this->giftMessage = $giftMessage;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    /**
     * @param null|string $ipAddress
     *
     * @return Orders
     */
    public function setIpAddress(?string $ipAddress): Orders
    {
        $this->ipAddress = $ipAddress;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    /**
     * @param null|string $userAgent
     *
     * @return Orders
     */
    public function setUserAgent(?string $userAgent): Orders
    {
        $this->userAgent = $userAgent;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getCheckoutSessionId(): ?string
    {
        return $this->checkoutSessionId;
    }

    /**
     * @param null|string $checkoutSessionId
     *
     * @return Orders
     */
    public function setCheckoutSessionId(?string $checkoutSessionId): Orders
    {
        $this->checkoutSessionId = $checkoutSessionId;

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
     * @return Orders
     */
    public function setNotes(?string $notes): Orders
    {
        $this->notes = $notes;

        return $this;
    }

    /**
     * @return OrderStatus
     */
    public function getOrderStatus(): OrderStatus
    {
        return $this->orderStatus;
    }

    /**
     * @param OrderStatus $orderStatus
     *
     * @return Orders
     */
    public function setOrderStatus(OrderStatus $orderStatus): Orders
    {
        $this->orderStatus = $orderStatus;

        return $this;
    }

    /**
     * @return Money
     */
    public function getOrderSubtotal(): Money
    {
        return $this->orderSubtotal;
    }

    /**
     * @param Money $orderSubtotal
     *
     * @return Orders
     */
    public function setOrderSubtotal(Money $orderSubtotal): Orders
    {
        $this->orderSubtotal = $orderSubtotal;

        return $this;
    }
}