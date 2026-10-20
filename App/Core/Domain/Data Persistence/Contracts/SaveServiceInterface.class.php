<?php

declare(strict_types=1);

interface SaveServiceInterface
{
    public function getModel(): Model;

    public function getValidationRules(): string;

    public function getEntityName(): string;

    public function getAddUrl(): string;

    public function getEditUrl(int $entityId): string;

    public function getEntityIdFromForm(array $formData): ?int;

    public function processFilePaths(
        array $formData,
        FileUploadCompositeInterface $uploadService,
    ): array;

    public function buildSaveEvent(EventDataDTO $eventData): AbstractEvent;

    public function getRedirectUrl(?int $entityId = null, string $operationType = ''): string;

    public function getSuccessMessage(string $operationType, bool $wasSkipped): string;  // Still in interface

    public function getErrorRedirectUrl(array $formData): string;

    public function setVariant(?EntityVariantInterface $variant): SaveServiceInterface;

    public function getVariant(): ?EntityVariantInterface;

    public function setEntityKey(?EntityKey $entityKey = null): self;

    public function getEntityKey(): ?EntityKey;
}