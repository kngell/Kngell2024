<?php

declare(strict_types=1);

final class EntityServiceFactory
{
    /** @var array<string, SaveServiceInterface> */
    private array $saveServices = [];

    /** @var array<string, DeleteServiceInterface> */
    private array $deleteServices = [];

    /** @var array<string, DeleteValidatorInterface> */
    private array $deleteValidators = [];

    public function __construct(
        private readonly ContainerInterface $app,
        private readonly EntityMetaRegistry $metaRegistry,
    ) {
    }

    // ─── Save service ─────────────────────────────────────────

    public function createSaveService(EntityKey $entityKey, ?EntityVariantInterface $variant = null): SaveServiceInterface
    {
        $entity = $entityKey->value;
        $key = $this->normalizeEntityKey($entity);

        return $this->saveServices[$key] ??= $this->buildSaveService($entityKey, $variant);
    }

    // ─── Delete service ───────────────────────────────────────

    public function createDeleteService(string $entity): DeleteServiceInterface
    {
        $key = $this->normalizeEntityKey($entity);

        return $this->deleteServices[$key] ??= $this->buildDeleteService($key);
    }

    // ─── Delete validator — always custom ─────────────────────

    public function createDeleteValidator(string $entity): DeleteValidatorInterface
    {
        $key = $this->normalizeEntityKey($entity);

        return $this->deleteValidators[$key] ??= $this->buildDeleteValidator($key);
    }

    // ─── Table factory ────────────────────────────────────────

    public function getTableFactory(string $entity): ?object
    {
        $crud = $this->crudFor($this->normalizeEntityKey($entity));

        if ($crud->tableFactory === null) {
            return null;
        }

        return $this->app->get($crud->tableFactory);
    }

    public function createTableFactory(string $entity, ?ContainerInterface $container = null): AbstractTableConfigFactory
    {
        $factory = $this->getTableFactory($entity);

        if (!$factory instanceof AbstractTableConfigFactory) {
            throw new RuntimeException(sprintf('No table_factory for "%s"', $entity));
        }

        return $factory;
    }

    // ─── Adapter ──────────────────────────────────────────────

    public function getAdapter(string $entity): ?object
    {
        $crud = $this->crudFor($this->normalizeEntityKey($entity));

        if ($crud->adapterClass === null) {
            return null;
        }

        return $this->app->get($crud->adapterClass);
    }

    public function createPaginatedAdapter(
        string $entity,
        ?ContainerInterface $container = null,
        ?EntityVariantInterface $variant = null,
    ): PaginatedEntityAdapterInterface {
        $c = $container ?? $this->app;
        $key = $this->normalizeEntityKey($entity);
        $crud = $this->crudFor($key);

        if ($crud->adapterClass !== null) {
            return $this->buildCustomAdapter($c, $crud, $variant);
        }

        return $this->buildGenericAdapter($c, $key, $crud, $variant);
    }

    // ─── Public API accessor for consumers ────────────────────

    public function getCrudConfig(string $entityKey): EntityCrudConfig
    {
        return $this->crudFor($this->normalizeEntityKey($entityKey));
    }

    // ─── BC aliases ───────────────────────────────────────────

    public function createSaveServiceBc(EntityKey $entityKey, ContainerInterface $container): SaveServiceInterface
    {
        return $this->createSaveService($entityKey);
    }

    public function createDeleteServiceBc(string $entityKey, ContainerInterface $container): DeleteServiceInterface
    {
        return $this->createDeleteService($entityKey);
    }

    public function createTableFactoryBc(string $entityKey, ContainerInterface $container): AbstractTableConfigFactory
    {
        return $this->createTableFactory($entityKey, $container);
    }

    public function createPaginatedAdapterBc(string $entityKey, ContainerInterface $container): PaginatedEntityAdapterInterface
    {
        return $this->createPaginatedAdapter($entityKey, $container);
    }

    // ─── Cache management ─────────────────────────────────────

    public function clearCache(): void
    {
        $this->saveServices = [];
        $this->deleteServices = [];
        $this->deleteValidators = [];
    }

    public function createFormFactory(string $entityKey): AbstractFormConfigFactory
    {
        $crud = $this->crudFor($entityKey);

        if ($crud->formFactory !== null) {
            return $this->app->get($crud->formFactory);
        }

        // Generic fallback: if EntityMeta has a form block, use GenericFormConfigFactory
        // Otherwise assume custom per-entity factory exists by naming convention.
        $key = EntityKey::tryFrom($entityKey);
        if ($key !== null) {
            $meta = $this->metaRegistry->get($key);
            if ($meta->form !== null) {
                // Use a lightweight generic factory that delegates to EntityMeta
                return $this->buildGenericFormFactory($key, $meta);
            }
        }

        // Try custom naming convention before failing
        $custom = $this->guessCustomFormFactory($entityKey);
        if ($custom !== null && $this->app->has($custom)) {
            return $this->app->get($custom);
        }
        if ($custom !== null && class_exists($custom)) {
            // Instantiate with EntityMetaRegistry if possible
            try {
                return $this->app->get($custom);
            } catch (Throwable) {
                return new $custom($this->metaRegistry);
            }
        }

        throw new RuntimeException(sprintf(
            'No formFactory configured for "%s". '
            . 'Add "crud.formFactory" to config/entities/%s.yaml or provide a form: block for generic fallback.',
            $entityKey,
            $entityKey,
        ));
    }

    private function buildGenericFormFactory(EntityKey $key, EntityMeta $meta): AbstractFormConfigFactory
    {
        // Anonymous generic factory that exposes EntityMeta form data via base class YAML delegation
        return new class ($this->metaRegistry, $key) extends AbstractFormConfigFactory {
            public function __construct(
                EntityMetaRegistry $registry,
                private readonly EntityKey $entityKey,
            ) {
                parent::__construct($registry);
            }

            protected function entityKey(): ?EntityKey
            {
                return $this->entityKey;
            }
            // All other behavior delegates to parent's entityMeta() -> YAML fallback
        };
    }

    private function guessCustomFormFactory(string $entityKey): ?string
    {
        $studly = str_replace('_', '', ucwords($entityKey, '_'));
        $candidates = [
            $studly . 'FormConfigFactory',
            'CategoryFormConfigFactory', // fallback handled per entity but generic guess
        ];
        // Generic guess based on entity name
        $guess = $studly . 'FormConfigFactory';
        return class_exists($guess) ? $guess : null;
    }

    private function buildSaveService(EntityKey $entityKey, ?EntityVariantInterface $variant = null): SaveServiceInterface
    {
        $key = $entityKey->value;
        $key = $this->normalizeEntityKey($key);
        $crud = $this->crudFor($key);
        if ($crud->saveService !== null && !$this->isGenericSaveService($crud->saveService)) {
            /** @var SaveServiceInterface */
            $saveService = $this->app->get($crud->saveService);
            return $saveService->setEntityKey($entityKey)
                ->setVariant($variant);
        }

        // Generic fallback (also when saveService === 'SaveService' or null).
        $saveServie = new SaveService(
            key: $entityKey,
            config: $crud,
            meta: $this->metaRegistry->get($entityKey),
            model: $this->resolveModel($crud),
            routes: $this->app->get(EntityRoutes::class),
            messages: $this->app->get(EntityMessages::class),
        );
        return $saveServie->setEntityKey($entityKey)->setVariant($variant);
    }

    private function isGenericSaveService(string $class): bool
    {
        return $class === SaveService::class
            || $class === 'SaveService'
            || str_ends_with($class, '\\SaveService');
    }

    private function buildDeleteService(string $entityKey): DeleteServiceInterface
    {
        $crud = $this->crudFor($entityKey);

        if ($crud->deleteService !== null && !$this->isGenericDeleteService($crud->deleteService)) {
            return $this->app->get($crud->deleteService);
        }

        return new DeleteService(
            key:    EntityKey::from($entityKey),
            config: $crud,
            meta:   $this->metaRegistry->get(EntityKey::from($entityKey)),
            model:  $this->resolveModel($crud),
        );
    }

    private function isGenericDeleteService(string $class): bool
    {
        return $class === DeleteService::class
            || $class === 'DeleteService'
            || str_ends_with($class, '\\DeleteService');
    }

    private function buildDeleteValidator(string $entityKey): DeleteValidatorInterface
    {
        $crud = $this->crudFor($entityKey);

        if ($crud->validator === null) {
            throw new RuntimeException(sprintf(
                'No delete validator configured for "%s". '
                . 'Add "crud.validator" to config/entities/%s.yaml.',
                $entityKey,
                $entityKey,
            ));
        }

        // Allow graceful fallback if validator class was referenced in YAML but
        // hasn't been created yet (e.g. stock_event.yaml -> StockEventDeleteValidator).
        if (!$this->app->has($crud->validator) && !class_exists($crud->validator)) {
            throw new RuntimeException(sprintf(
                'Delete validator "%s" for entity "%s" not found. '
                . 'Create class %s or change crud.validator in config/entities/%s.yaml',
                $crud->validator,
                $entityKey,
                $crud->validator,
                $entityKey,
            ));
        }

        try {
            return $this->app->get($crud->validator);
        } catch (Throwable $e) {
            throw new RuntimeException(sprintf(
                'Failed to instantiate validator "%s" for "%s": %s',
                $crud->validator,
                $entityKey,
                $e->getMessage(),
            ), 0, $e);
        }
    }

    private function buildCustomAdapter(
        ContainerInterface $c,
        EntityCrudConfig $crud,
        ?EntityVariantInterface $variant = null,
    ): PaginatedEntityAdapterInterface {
        $modelClass = $crud->modelClass
            ?? throw new RuntimeException(sprintf('No model class for "%s"', $crud->entityKey));

        $model = $c->get($modelClass);

        if ($c->has($crud->adapterClass)) {
            try {
                return $c->get($crud->adapterClass);
            } catch (Throwable) {
                // Fall through to direct instantiation.
            }
        }

        return new ($crud->adapterClass)($model, variant: $variant);
    }

    private function buildGenericAdapter(
        ContainerInterface $c,
        string $entityKey,
        EntityCrudConfig $crud,
        ?EntityVariantInterface $variant = null,
    ): PaginatedEntityAdapterInterface {
        $key = EntityKey::tryFrom($entityKey)
            ?? throw new InvalidArgumentException(sprintf(
                'Unknown entity key "%s"',
                $entityKey,
            ));

        $meta = $this->metaRegistry->get($key, $variant);

        if ($meta->adapter === null) {
            throw new RuntimeException(sprintf(
                'Entity "%s" has no "adapter:" block in config/entities/%s.yaml '
                . 'and no custom adapter class configured.',
                $entityKey,
                $entityKey,
            ));
        }

        $modelClass = $crud->modelClass
            ?? throw new RuntimeException(sprintf('No model class for "%s"', $entityKey));

        return new PaginatedAdapter($meta, $c->get($modelClass), variant: $variant);
    }
    // ─── Private helpers ──────────────────────────────────────

    private function crudFor(string $entityKey): EntityCrudConfig
    {
        $key = EntityKey::tryFrom($entityKey)
            ?? throw new InvalidArgumentException(sprintf(
                'Unknown entity key "%s"',
                $entityKey,
            ));

        return $this->metaRegistry->get($key)->crud
            ?? throw new RuntimeException(sprintf(
                'No CRUD config for "%s". Add a "crud:" block to config/entities/%s.yaml',
                $entityKey,
                $entityKey,
            ));
    }

    private function resolveModel(EntityCrudConfig $crud): Model
    {
        if ($crud->modelClass === null) {
            throw new RuntimeException(sprintf(
                'No modelClass configured for entity "%s".',
                $crud->entityKey,
            ));
        }

        return $this->app->get($crud->modelClass);
    }

    private function normalizeEntityKey(string $entity): string
    {
        if (str_contains($entity, '\\') || class_exists($entity)) {
            $shortName = $this->getShortClassName($entity);
            return StringUtils::studlyCapsToUnderscore($shortName);
        }
        return $entity;
    }

    private function getShortClassName(string $fullClass): string
    {
        if (str_contains($fullClass, '\\')) {
            $parts = explode('\\', $fullClass);
            return end($parts);
        }
        return $fullClass;
    }
}