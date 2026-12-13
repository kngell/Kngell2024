<?php

declare(strict_types=1);

final readonly class EntityMessages
{
    public function __construct(
        private EntityMetaRegistry $meta,
    ) {
    }

    public function successMessage(
        EntityKey $key,
        string $operationType,
        bool $wasSkipped = false,
        ?EntityVariantInterface $variant = null,
    ): string {
        $displayName = $this->meta->get($key, $variant)->displayName;

        return match (strtolower($operationType)) {
            'insert' => "The {$displayName} has been created successfully",
            'update' => $wasSkipped
                ? "No changes were made to the {$displayName}"
                : "The {$displayName} has been updated successfully",
            'delete' => "The {$displayName} has been deleted successfully",
            default => "{$displayName} operation completed",
        };
    }

    public function entityIdKey(EntityKey $key): string
    {
        return $key->value . '_id';
    }

    public function entityIdFromForm(EntityKey $key, array $formData): ?int
    {
        $idKey = $this->entityIdKey($key);
        return isset($formData[$idKey]) ? (int) $formData[$idKey] : null;
    }
}