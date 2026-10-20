<?php

declare(strict_types=1);

abstract class AbstractSaveService implements SaveServiceInterface
{
    protected ?EntityKey $entityKey = null;

    abstract public function getModel(): Model;

    abstract public function getValidationRules(): string;

    abstract public function getEntityName(): string;

    abstract public function buildSaveEvent(EventDataDTO $eventData): AbstractEvent;

    abstract public function getAddUrl(): string;

    abstract public function getEditUrl(int $entityId): string;

    abstract public function getEntityIdFromForm(array $formData): ?int;

    // Default implementation - can be overridden
    public function processFilePaths(
        array $formData,
        FileUploadCompositeInterface $uploadService,
    ): array {
        return [];
    }

    public function getRedirectUrl(?int $entityId = null, string $operationType = ''): string
    {
        $operationType = strtolower($operationType);

        if (in_array($operationType, ['insert', 'update']) && $entityId) {
            return $this->getEditUrl($entityId);
        }

        return '';
    }

    public function setEntityKey(?EntityKey $entityKey = null): SaveServiceInterface
    {
        $this->entityKey = $entityKey;
        return $this;
    }

    // Keep getSuccessMessage in Abstract
    public function getSuccessMessage(string $operationType, bool $wasSkipped): string
    {
        $entity = ucfirst($this->getEntityName());
        $operationType = strtolower($operationType);

        return match ($operationType) {
            'insert' => "The {$entity} has been created successfully",
            'update' => !$wasSkipped
                ? "The {$entity} has been updated successfully"
                : "No changes were made to the {$this->getEntityName()}",
            'delete' => "The {$entity} has been deleted successfully",
            'archive' => "The {$entity} has been archived successfully",
            'restore' => "The {$entity} has been restored successfully",
            default => "{$entity} operation completed",
        };
    }

    public function getErrorRedirectUrl(array $formData): string
    {
        $entityId = $this->getEntityIdFromForm($formData);

        if ($entityId) {
            return $this->getEditUrl($entityId);
        }
        return $this->getAddUrl();
    }

    /**
     * @param null|EntityVariantInterface $variant
     *
     * @return SaveServiceInterface
     */
    public function setVariant(?EntityVariantInterface $variant): SaveServiceInterface
    {
        return $this;
    }

    public function getVariant(): ?EntityVariantInterface
    {
        return null;
    }

    /**
     * @return null|EntityKey
     */
    public function getEntityKey(): ?EntityKey
    {
        return $this->entityKey;
    }
}