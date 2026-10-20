<?php

declare(strict_types=1);

final class StockReceipt extends Entity implements TimestampableInterface
{
    use EntityTimestampableTrait;

    #[DisplayFormat(
        obfuscate: true,
        obfuscationStrategy: 'hashid',
        nullPlaceholder: 'No ID',
    )]
    #[EntityFieldId(name: 'st_receipt_id', type: FieldType::INT)]
    private int $id;

    private int $stockEventId;
    private StockQualityStatus $qualityStatus = StockQualityStatus::PENDING;
    private ?DateTimeImmutable $inspectionDate = null;
    private ?string $qualityNotes = null;
    private ?string $attachmentPath = null;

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
     * @return StockReceipt
     */
    public function setId(int $id): StockReceipt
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
     * @return StockReceipt
     */
    public function setStockEventId(int $stockEventId): StockReceipt
    {
        $this->stockEventId = $stockEventId;

        return $this;
    }

    /**
     * @return StockQualityStatus
     */
    public function getQualityStatus(): StockQualityStatus
    {
        return $this->qualityStatus;
    }

    /**
     * @param StockQualityStatus $qualityStatus
     *
     * @return StockReceipt
     */
    public function setQualityStatus(StockQualityStatus $qualityStatus): StockReceipt
    {
        $this->qualityStatus = $qualityStatus;

        return $this;
    }

    /**
     * @return null|DateTimeImmutable
     */
    public function getInspectionDate(): ?DateTimeImmutable
    {
        return $this->inspectionDate;
    }

    /**
     * @param null|DateTimeImmutable $inspectionDate
     *
     * @return StockReceipt
     */
    public function setInspectionDate(?DateTimeImmutable $inspectionDate): StockReceipt
    {
        $this->inspectionDate = $inspectionDate;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getQualityNotes(): ?string
    {
        return $this->qualityNotes;
    }

    /**
     * @param null|string $qualityNotes
     *
     * @return StockReceipt
     */
    public function setQualityNotes(?string $qualityNotes): StockReceipt
    {
        $this->qualityNotes = $qualityNotes;

        return $this;
    }

    /**
     * @return null|string
     */
    public function getAttachmentPath(): ?string
    {
        return $this->attachmentPath;
    }

    /**
     * @param null|string $attachmentPath
     *
     * @return StockReceipt
     */
    public function setAttachmentPath(?string $attachmentPath): StockReceipt
    {
        $this->attachmentPath = $attachmentPath;

        return $this;
    }
}