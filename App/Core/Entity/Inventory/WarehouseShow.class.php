<?php

declare(strict_types=1);

class WarehouseShow extends Entity implements TimestampableInterface, SoftDeletableInterface
{
    use EntityTimestampableTrait;
    use SoftDeletableTrait;

    protected const array RELATIONSHIPS = [
        'country' => [
            'class' => Country::class,
            'type' => 'one-to-one',
            'collection' => false,
            'foreign_key' => 'country_id',
        ],
        'user' => [
            'class' => User::class,
            'type' => 'one-to-one',
            'collection' => false,
            'foreign_key' => 'managed_by',
        ],
    ];

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private string $name;
    private string $code;
    private ?string $addressLine1 = null;
    private ?string $addressLine2 = null;
    private ?string $city = null;
    private ?string $state = null;
    private ?string $postalCode = null;
    private ?Country $country = null;
    private ?string $phone = null;
    private ?string $email = null;
    private ?User $user = null;
    private bool $isActive = true;
    private bool $isPrimary = false;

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
     * @return WarehouseShow
     */
    public function setId(int $id): WarehouseShow
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @param string $name
     *
     * @return WarehouseShow
     */
    public function setName(string $name): WarehouseShow
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @return string
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @param string $code
     *
     * @return WarehouseShow
     */
    public function setCode(string $code): WarehouseShow
    {
        $this->code = $code;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getCity(): ?string
    {
        return $this->city;
    }

    /**
     * @param null|string $city
     *
     * @return WarehouseShow
     */
    public function setCity(?string $city): WarehouseShow
    {
        $this->city = $city;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getState(): ?string
    {
        return $this->state;
    }

    /**
     * @param null|string $state
     *
     * @return WarehouseShow
     */
    public function setState(?string $state): WarehouseShow
    {
        $this->state = $state;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getPostalCode(): ?string
    {
        return $this->postalCode;
    }

    /**
     * @param null|string $postalCode
     *
     * @return WarehouseShow
     */
    public function setPostalCode(?string $postalCode): WarehouseShow
    {
        $this->postalCode = $postalCode;

        return $this;
    }

    /**
     * @return null|Country
     */
    public function getCountry(): ?Country
    {
        return $this->country;
    }

    /**
     * @param null|Country $country
     *
     * @return WarehouseShow
     */
    public function setCountry(?Country $country): WarehouseShow
    {
        $this->country = $country;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getPhone(): ?string
    {
        return $this->phone;
    }

    /**
     * @param null|string $phone
     *
     * @return WarehouseShow
     */
    public function setPhone(?string $phone): WarehouseShow
    {
        $this->phone = $phone;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getEmail(): ?string
    {
        return $this->email;
    }

    /**
     * @param null|string $email
     *
     * @return WarehouseShow
     */
    public function setEmail(?string $email): WarehouseShow
    {
        $this->email = $email;

        return $this;
    }

    /**
     * @return null|User
     */
    public function getUser(): ?User
    {
        return $this->user;
    }

    /**
     * @param null|User $user
     *
     * @return WarehouseShow
     */
    public function setUser(?User $user): WarehouseShow
    {
        $this->user = $user;

        return $this;
    }

    /**
     * @return bool
     */
    public function getIsActive(): bool
    {
        return $this->isActive;
    }

    /**
     * @param bool $isActive
     *
     * @return WarehouseShow
     */
    public function setIsActive(bool $isActive): WarehouseShow
    {
        $this->isActive = $isActive;

        return $this;
    }

    /**
     * @return bool
     */
    public function getIsPrimary(): bool
    {
        return $this->isPrimary;
    }

    /**
     * @param bool $isPrimary
     *
     * @return WarehouseShow
     */
    public function setIsPrimary(bool $isPrimary): WarehouseShow
    {
        $this->isPrimary = $isPrimary;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getAddressLine1(): ?string
    {
        return $this->addressLine1;
    }

    /**
     * @param null|string $addressLine1
     *
     * @return WarehouseShow
     */
    public function setAddressLine1(?string $addressLine1): WarehouseShow
    {
        $this->addressLine1 = $addressLine1;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getAddressLine2(): ?string
    {
        return $this->addressLine2;
    }

    /**
     * @param null|string $addressLine2
     *
     * @return WarehouseShow
     */
    public function setAddressLine2(?string $addressLine2): WarehouseShow
    {
        $this->addressLine2 = $addressLine2;

        return $this;
    }
}