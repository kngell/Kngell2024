<?php

declare(strict_types=1);

final class SaveService extends AbstractSaveService
{
    private ?EntityVariantInterface $variant = null;

    public function __construct(
        private readonly EntityKey $key,
        private readonly EntityCrudConfig $config,
        private readonly EntityMeta $meta,
        private readonly Model $model,
        private readonly EntityRoutes $routes,
        private readonly EntityMessages $messages,
    ) {
    }

    #[Override]
    public function getModel(): Model
    {
        return $this->model;
    }

    #[Override]
    public function getEntityName(): string
    {
        return $this->key->value;
    }

    public function getEntityClass(): string
    {
        return $this->config->entityClass;
    }

    #[Override]
    public function getValidationRules(): string
    {
        return $this->config->validationRules
            ?? throw new RuntimeException(sprintf(
                'No validationRules configured for %s',
                $this->key->name,
            ));
    }

    #[Override]
    public function getAddUrl(): string
    {
        return $this->routes->addUrl($this->key, $this->variant);
    }

    #[Override]
    public function getEditUrl(int $entityId): string
    {
        return $this->routes->editUrl($this->key, $entityId, $this->variant);
    }

    #[Override]
    public function getEntityIdFromForm(array $formData): ?int
    {
        return $this->messages->entityIdFromForm($this->key, $formData);
    }

    #[Override]
    public function getRedirectUrl(?int $entityId = null, string $operationType = ''): string
    {
        $operationType = strtolower($operationType);

        if (in_array($operationType, ['insert', 'update'], true) && $entityId) {
            return $this->getEditUrl($entityId);
        }

        return $this->routes->listUrl($this->key, $this->variant);
    }

    #[Override]
    public function getSuccessMessage(string $operationType, bool $wasSkipped): string
    {
        return $this->messages->successMessage(
            $this->key,
            $operationType,
            $wasSkipped,
            $this->variant,
        );
    }

    #[Override]
    public function processFilePaths(
        array $formData,
        FileUploadCompositeInterface $uploadService,
    ): array {
        if ($this->config->fileProcessor === null) {
            return [];
        }

        return ($this->config->fileProcessor)($formData, $uploadService);
    }

    #[Override]
    public function buildSaveEvent(EventDataDTO $eventData): AbstractEvent
    {
        $eventClass = $this->config->eventClass
            ?? throw new RuntimeException(sprintf(
                'No eventClass configured for %s',
                $this->key->name,
            ));

        return new $eventClass($eventData);
    }

    /**
     * @param null|EntityVariantInterface $variant
     *
     * @return SaveServiceInterface
     */
    public function setVariant(?EntityVariantInterface $variant): SaveServiceInterface
    {
        $this->variant = $variant;
        return $this;
    }

    /**
     * @return null|EntityVariantInterface
     */
    public function getVariant(): ?EntityVariantInterface
    {
        return $this->variant;
    }
}