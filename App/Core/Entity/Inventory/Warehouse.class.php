<?php

declare(strict_types=1);

class Warehouse extends Entity implements TimestampableInterface, SoftDeletableInterface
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

    private string $name;
    private string $code;
    private ?string $address_line1 = null;
    private ?string $address_line2 = null;
    private ?string $city = null;
    private ?string $state = null;
    private ?string $postalCode = null;
    private ?int $countryId = null;
    private ?string $phone = null;
    private ?string $email = null;
    private ?int $managedBy = null;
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
     * @return Warehouse
     */
    public function setId(int $id): Warehouse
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
     * @return Warehouse
     */
    public function setName(string $name): Warehouse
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
     * @return Warehouse
     */
    public function setCode(string $code): Warehouse
    {
        $this->code = $code;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getAddress_line1(): ?string
    {
        return $this->address_line1;
    }

    /**
     * @param null|string $address_line1
     *
     * @return Warehouse
     */
    public function setAddress_line1(?string $address_line1): Warehouse
    {
        $this->address_line1 = $address_line1;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getAddress_line2(): ?string
    {
        return $this->address_line2;
    }

    /**
     * @param null|string $address_line2
     *
     * @return Warehouse
     */
    public function setAddress_line2(?string $address_line2): Warehouse
    {
        $this->address_line2 = $address_line2;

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
     * @return Warehouse
     */
    public function setCity(?string $city): Warehouse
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
     * @return Warehouse
     */
    public function setState(?string $state): Warehouse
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
     * @return Warehouse
     */
    public function setPostalCode(?string $postalCode): Warehouse
    {
        $this->postalCode = $postalCode;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getCountryId(): ?int
    {
        return $this->countryId;
    }

    /**
     * @param null|int $countryId
     *
     * @return Warehouse
     */
    public function setCountryId(?int $countryId): Warehouse
    {
        $this->countryId = $countryId;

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
     * @return Warehouse
     */
    public function setPhone(?string $phone): Warehouse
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
     * @return Warehouse
     */
    public function setEmail(?string $email): Warehouse
    {
        $this->email = $email;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getManagedBy(): ?int
    {
        return $this->managedBy;
    }

    /**
     * @param null|int $managedBy
     *
     * @return Warehouse
     */
    public function setManagedBy(?int $managedBy): Warehouse
    {
        $this->managedBy = $managedBy;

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
     * @return Warehouse
     */
    public function setIsActive(bool $isActive): Warehouse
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
     * @return Warehouse
     */
    public function setIsPrimary(bool $isPrimary): Warehouse
    {
        $this->isPrimary = $isPrimary;

        return $this;
    }
}