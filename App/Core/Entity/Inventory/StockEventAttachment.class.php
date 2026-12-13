<?php

declare(strict_types=1);

class StockEventAttachment extends Entity implements TimestampableInterface
{
    use EntityTimestampableTrait;

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private int $stockEventId;
    private AttachmentKind $attachmentKind = AttachmentKind::OTHER;
    private string $filePath;
    private ?string $originalName = null;
    private ?string $mimeType = null;
    private ?string $sizeBytes = null;
    private ?string $altText = null;
    private ?int $uploadedBy = null;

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
     * @return StockEventAttachment
     */
    public function setId(int $id): StockEventAttachment
    {
        $this->id = $id;

        return $this;
    }

    /**
     * @return int
     */
    public function getStockEventId(): int
    {
        return $this->stockEventId;
    }

    /**
     * @param int $stockEventId
     *
     * @return StockEventAttachment
     */
    public function setStockEventId(int $stockEventId): StockEventAttachment
    {
        $this->stockEventId = $stockEventId;

        return $this;
    }

    /**
     * @return AttachmentKind
     */
    public function getAttachmentKind(): AttachmentKind
    {
        return $this->attachmentKind;
    }

    /**
     * @param AttachmentKind $attachmentKind
     *
     * @return StockEventAttachment
     */
    public function setAttachmentKind(AttachmentKind $attachmentKind): StockEventAttachment
    {
        $this->attachmentKind = $attachmentKind;

        return $this;
    }

    /**
     * @return string
     */
    public function getFilePath(): string
    {
        return $this->filePath;
    }

    /**
     * @param string $filePath
     *
     * @return StockEventAttachment
     */
    public function setFilePath(string $filePath): StockEventAttachment
    {
        $this->filePath = $filePath;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getOriginalName(): ?string
    {
        return $this->originalName;
    }

    /**
     * @param null|string $originalName
     *
     * @return StockEventAttachment
     */
    public function setOriginalName(?string $originalName): StockEventAttachment
    {
        $this->originalName = $originalName;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getMimeType(): ?string
    {
        return $this->mimeType;
    }

    /**
     * @param null|string $mimeType
     *
     * @return StockEventAttachment
     */
    public function setMimeType(?string $mimeType): StockEventAttachment
    {
        $this->mimeType = $mimeType;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getSizeBytes(): ?string
    {
        return $this->sizeBytes;
    }

    /**
     * @param null|string $sizeBytes
     *
     * @return StockEventAttachment
     */
    public function setSizeBytes(?string $sizeBytes): StockEventAttachment
    {
        $this->sizeBytes = $sizeBytes;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getAltText(): ?string
    {
        return $this->altText;
    }

    /**
     * @param null|string $altText
     *
     * @return StockEventAttachment
     */
    public function setAltText(?string $altText): StockEventAttachment
    {
        $this->altText = $altText;

        return $this;
    }

    /**
     * @return null|int
     */
    public function getUploadedBy(): ?int
    {
        return $this->uploadedBy;
    }

    /**
     * @param null|int $uploadedBy
     *
     * @return StockEventAttachment
     */
    public function setUploadedBy(?int $uploadedBy): StockEventAttachment
    {
        $this->uploadedBy = $uploadedBy;

        return $this;
    }
}