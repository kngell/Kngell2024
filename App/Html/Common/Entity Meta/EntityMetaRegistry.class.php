<?php

declare(strict_types=1);
final class EntityMetaRegistry
{
    private const array MIGRATED_ENTITIES = [
        EntityKey::CATEGORY,
        EntityKey::PRODUCT,
        EntityKey::HERO,
        EntityKey::WAREHOUSE,
        EntityKey::STOCK_MOVEMENT,
        EntityKey::STOCK_EVENT,
        EntityKey::ORDERS,
        EntityKey::USER_ADDRESS,
        EntityKey::FOOTER_COLUMN,
        EntityKey::FOOTER_COLUMN_SHOW,
        EntityKey::FOOTER_ABOUT,
        EntityKey::FOOTER_SOCIAL,
        EntityKey::FOOTER_MENU_LINK,
        EntityKey::CONTENT_BLOCK,
        EntityKey::CONTENT_BLOCK_SHOW,
    ];

    /** @var array<string, EntityMeta> */
    private array $cache = [];

    public function __construct()
    {
    }

    public function get(EntityKey $key, ?EntityVariantInterface $variant = null): EntityMeta
    {
        $cacheKey = $variant !== null
            ? $key->value . ':' . $variant->value()
            : $key->value;

        if (str_ends_with($cacheKey, '_show')) {
            $cacheKey = substr($cacheKey, 0, -strlen('_show'));
        }

        return $this->cache[$cacheKey] ??= $this->build($key, $variant);
    }

    public function findByEntityClass(string $entityClass): ?EntityKey
    {
        foreach (EntityKey::cases() as $case) {
            if ($case->getEntityClass() === $entityClass) {
                return $case;
            }
        }
        return null;
    }

    private function build(EntityKey $key, ?EntityVariantInterface $variant = null): EntityMeta
    {
        $raw = $this->tryLoadRaw($key);

        return new EntityMeta(
            key: $key,
            entityClass: $key->getEntityClass(),
            plural: $this->resolvePlural($key, $raw, $variant),
            displayName: $this->resolveDisplayName($key, $raw, $variant),
            basePath: $raw !== null ? $this->requireString($key, $raw, 'basePath') : '',
            cache: $raw !== null && isset($raw['cache']) ? $this->buildCache($key, $raw) : null,
            crud: $this->resolveCrud($key, $raw),
            form: $raw !== null && isset($raw['form']) ? $this->buildForm($key, $raw['form']) : null,
            table: $raw !== null && isset($raw['table']) ? $this->buildTable($key, $raw['table']) : null,
            adapter: $raw !== null && isset($raw['adapter']) ? $this->buildAdapter($key, $raw['adapter']) : null,
            listeners: $raw !== null && isset($raw['listeners']) ? $this->buildListeners($key, $raw['listeners']) : null,
        );
    }

    private function tryLoadRaw(EntityKey $key): ?array
    {
        $this->assertValidKey($key);
        $file = $key->value;
        if (str_ends_with($key->value, '_show')) {
            $file = substr($key->value, 0, -strlen('_show'));
        }

        try {
            return YamlFile::loadFile(
                $file,
                CONFIG_PATH . DS . 'Entities' . DS,
            );
        } catch (RuntimeException) {
            return null;
        }
    }

    private function resolveCrud(EntityKey $key, ?array $raw): ?EntityCrudConfig
    {
        if ($raw !== null && isset($raw['crud'])) {
            return $this->buildCrud($key, $raw['crud']);
        }

        return null;
    }

    private function buildCrud(EntityKey $key, array $raw): EntityCrudConfig
    {
        return new EntityCrudConfig(
            entityKey: $key->value,
            entityClass: $key->getEntityClass(),
            linksEnumClass:  $this->requireString($key, $raw, 'linksEnum'),
            validator: $raw['validator'] ?? null,
            saveService: $raw['saveService'] ?? null,
            deleteService: $raw['deleteService'] ?? null,
            modelClass: $raw['modelClass'] ?? null,
            eventClass: $raw['eventClass'] ?? null,
            validationRules: $raw['validationRules'] ?? null,
            fileProcessor: $raw['fileProcessor'] ?? null,
            businessRules: $raw['businessRules'] ?? null,
            labelKey: $raw['labelKey'] ?? null,
            listRoute: $raw['listRoute'] ?? null,
            formFactory: $raw['formFactory'] ?? null,
            tableFactory: $raw['tableFactory'] ?? null,
            adapterClass: $raw['adapterClass'] ?? null,
            variantEnumClass: $raw['variantEnumClass'] ?? null,
            variantRequestKey: $raw['variantRequestKey'] ?? null,
        );
    }

    private function assertValidKey(EntityKey $key): void
    {
        if (!StringUtils::isSnakeCase($key->value)) {
            throw new InvalidArgumentException(sprintf(
                'EntityKey::%s value "%s" is not snake_case; cannot be used as a config file name',
                $key->name,
                $key->value,
            ));
        }
    }

    private function resolvePlural(EntityKey $key, ?array $raw, ?EntityVariantInterface $variant = null): string
    {
        if ($key === EntityKey::CONTENT_BLOCK) {
            return $this->requireBlockType($key, $variant)->getEntityPluralName();
        }

        return $raw['plural']
            ?? $key->value . 's';
    }

    private function resolveDisplayName(EntityKey $key, ?array $raw, ?EntityVariantInterface $variant): string
    {
        if ($key === EntityKey::CONTENT_BLOCK) {
            return $this->requireBlockType($key, $variant)->getPageTitle();
        }
        if ($key === EntityKey::STOCK_EVENT && $variant instanceof StockEventType) {
            return $variant->titleForEdit();
        }
        return $raw['displayName'] ?? ucwords(str_replace('_', ' ', $key->value));
    }

    private function buildCache(EntityKey $key, array $raw): EntityCacheConfig
    {
        $cache = $raw['cache']
    ?? throw new InvalidArgumentException(
        sprintf('%s.yaml: missing "cache" section', $key->value),
    );

        return new EntityCacheConfig(
            folder: $this->requireString($key, $cache, 'folder'),
            subFolder: $this->requireString($key, $cache, 'subFolder'),
            pageTtl: $this->requireInt($key, $cache, 'pageTtl'),
            entityTtl: $this->requireInt($key, $cache, 'entityTtl'),
        );
    }

    private function buildForm(EntityKey $key, array $form): EntityFormMeta
    {
        $sectionEnum = $form['sectionEnum'] ?? null;

        if ($sectionEnum !== null && !enum_exists($sectionEnum)) {
            throw new InvalidArgumentException(
                "config/entities/{$key->value}.yaml: form.sectionEnum '{$sectionEnum}' does not exist",
            );
        }

        // Validate every section key against the declared enum.
        if ($sectionEnum !== null && isset($form['sections'])) {
            foreach ($form['sections'] as $sectionKey) {
                if (is_string($sectionKey) && class_exists($sectionKey)) {
                    continue; // direct class reference
                }
                if (is_string($sectionKey) && $sectionEnum::tryFrom($sectionKey) !== null) {
                    continue; // valid enum value
                }
                throw new InvalidArgumentException(
                    "config/entities/{$key->value}.yaml: unknown section '{$sectionKey}'",
                );
            }
        }

        return new EntityFormMeta(
            title: $this->requireString($key, $form, 'title'),
            breadcrumbs: $form['breadcrumbs'] ?? [],
            sectionEnum: $sectionEnum,
            sections: $form['sections'] ?? [],
            hiddenFields: $form['hiddenFields'] ?? [],
            formId: $this->requireString($key, $form, 'formId'),
            formName: $this->requireString($key, $form, 'formName'),
            headerClass: $form['headerClass'] ?? [],
            headerClassTop: $form['headerClassTop'] ?? [],
            headerClassBottom: $form['headerClassBottom'] ?? [],
            formClass: $form['formClass'] ?? [],
            bodyClass: $form['bodyClass'] ?? [],
            footerClass:  $form['footerClass'] ?? [],
            tabContainerClass: $form['tabContainerClass'] ?? [],
            tabLabelContainerClass: $form['tabLabelContainerClass'] ?? [],
            contentContainerClass:  $form['contentContainerClass'] ?? [],
            submitText: $this->requireString($key, $form, 'submitText'),
            submitIcon: $this->requireString($key, $form, 'submitIcon'),
            showProgressBar: (bool) ($form['showProgressBar'] ?? false),
            displayKey: $form['displayKey'] ?? null,
            defaultInputLayoutName: $form['defaultInputLayoutName'] ?? null,
            defaultSectionIcon: $this->requireString($key, $form, 'defaultSectionIcon'),
            customAttributes: $form['customAttributes'] ?? [],
            assets:  $form['assets'] ?? [],
            template: $form['template'] ?? '/main_form',
        );
    }

    private function buildTable(EntityKey $key, array $table): EntityTableMeta
    {
        return new EntityTableMeta(
            caption: $this->requireString($key, $table, 'caption'),
            assets:  $table['assets'] ?? [],
            headerClass: $table['headerClass'] ?? [],
            headerClassTop: $table['headerClassTop'] ?? [],
            headerClassBottom: $table['headerClassBottom'] ?? [],
            bodyClass: $table['bodyClass'] ?? [],
            footerClass: $table['footerClass'] ?? [],
        );
    }

    private function buildAdapter(EntityKey $key, array $raw): EntityAdapterMeta
    {
        return new EntityAdapterMeta(
            sort: $raw['sort'] ?? [],
            searchFields: $raw['searchFields'] ?? [],
            extraConditions: $raw['extraConditions'] ?? [],
        );
    }

    /**
     * Parse and validate the per-entity `listeners:` block.
     *
     * Expected shape:
     *   listeners:
     *     product.saved:
     *       - { callback: FooListener, priority: 10 }
     *
     * @return array<string, array<int, array{callback: string, priority: int}>>
     */
    private function buildListeners(EntityKey $key, mixed $raw): array
    {
        if (!is_array($raw)) {
            throw new InvalidArgumentException(
                sprintf('%s.yaml: "listeners" must be a map of event => listeners', $key->value),
            );
        }

        $out = [];
        foreach ($raw as $eventName => $listeners) {
            if (!is_string($eventName) || $eventName === '') {
                throw new InvalidArgumentException(
                    sprintf('%s.yaml: listeners key must be a non-empty event name', $key->value),
                );
            }
            if (!is_array($listeners)) {
                throw new InvalidArgumentException(
                    sprintf('%s.yaml: listeners[%s] must be a list', $key->value, $eventName),
                );
            }
            // Normalize event name to lower for consistent matching with ListenerProvider
            $normalized = strtolower($eventName);
            $out[$normalized] = [];
            foreach ($listeners as $i => $entry) {
                if (!is_array($entry) || !isset($entry['callback']) || !is_string($entry['callback']) || $entry['callback'] === '') {
                    throw new InvalidArgumentException(
                        sprintf('%s.yaml: listeners[%s][%d] missing non-empty "callback"', $key->value, $eventName, $i),
                    );
                }
                $priority = $entry['priority'] ?? 0;
                if (!is_int($priority)) {
                    throw new InvalidArgumentException(
                        sprintf('%s.yaml: listeners[%s][%d] "priority" must be int', $key->value, $eventName, $i),
                    );
                }
                $out[$normalized][] = [
                    'callback' => $entry['callback'],
                    'priority' => $priority,
                ];
            }
        }

        return $out;
    }

    private function requireBlockType(EntityKey $key, ?EntityVariantInterface $variant = null): BlockType
    {
        return $variant
            ?? throw new InvalidArgumentException("BlockType required for {$key->name}");
    }

    private function requireString(EntityKey $key, array $raw, string $field): string
    {
        if (!isset($raw[$field]) || !is_string($raw[$field]) || $raw[$field] === '') {
            throw new InvalidArgumentException(sprintf(
                '%s.yaml: "%s" must be a non-empty string',
                $key->value,
                $field,
            ));
        }
        return $raw[$field];
    }

    private function requireInt(EntityKey $key, array $raw, string $field): int
    {
        if (!isset($raw[$field]) || !is_int($raw[$field])) {
            throw new InvalidArgumentException(sprintf(
                '%s.yaml: "%s" must be an integer',
                $key->value,
                $field,
            ));
        }
        return $raw[$field];
    }

    public static function migratedEntities(): array
    {
        return self::MIGRATED_ENTITIES;
    }
}