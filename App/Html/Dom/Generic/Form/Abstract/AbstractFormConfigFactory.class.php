<?php

declare(strict_types=1);

abstract class AbstractFormConfigFactory
{
    use BuildSectionRendererTrait;
    use NormalizesAssetsTrait;

    private ?EntityMeta $cachedMeta = null;

    public function __construct(
        private readonly EntityMetaRegistry $entityMetaRegistry,
    ) {
    }

    // ────────────────────────────────────────────────────────────
    // Public entry points
    // ────────────────────────────────────────────────────────────

    public function createFormConfig(): FormConfig
    {
        $meta = $this->entityMeta();
        $form = $meta?->form;

        $formKey = $meta?->key->value
            ?? $this->formKey();

        return FormConfig::create($formKey)
                ->setHeaderTitle($this->headerTitle())
                ->setDefaultSectionTitle($this->defaultSectionTitle())
                ->setDefaultSectionIcon($this->defaultSectionIcon() ?? $form?->defaultSectionIcon)
                ->setSubmitText($this->submitText() ?? $form?->submitText ?? 'Save')
                ->setSubmitIcon($this->submitIcon() ?? $form?->submitIcon ?? 'icon-save')
                ->setCustomAttributes($this->customAttributes() ?: ($form?->customAttributes ?? []))
                ->setFormClass($this->formClass() ?: ($form?->formClass ?? []))
                ->setFormId($this->formId() ?? $form?->formId)
                ->setFormName($this->formName() ?? $form?->formName)
                ->setFooterClass($this->footerClass() ?: ($form?->footerClass ?? []))
                ->setShowProgressBar($form?->showProgressBar ?? $this->showProgressBar())
                ->setFooterEnabled($this->isFooterEnabled())
                ->setDefaultInputLayoutName($this->defaultInputLayoutName() ?? $form?->defaultInputLayoutName)
                ->setFieldLayouts($this->getFieldLayouts())
                ->setFieldHandlers($this->getFieldHandlers())
                ->setFormContainerClass($this->getFormContainerClass() ?: ($form?->bodyClass ?? []))
                ->setLayoutBuilder($this->getLayoutBuilder())
                ->setSectionConfigs($this->buildSectionsConfig())
                ->setSections($this->buildSections() ?: ($form?->sections ?? []))
                ->setFields($this->getFields())
                ->setHiddenFields($this->getHiddenFields() ?: $this->buildHiddenFieldsFromMeta($form))
                ->setSectionGroupManager($this->sectionGroupManager())
                ->setEnumClass($this->getEnumClass() ?? $form?->sectionEnum)
                ->setTabConfig($this->tabConfig())
                ->setTabComponentConfig($this->getTabComponentConfig())
                ->setStepConfig($this->stepConfig())
                ->setAssets($this->normalizeAssets($this->getAssets() ?: $this->buildAssetsFromMeta($form)))
                ->setDisplayKey($this->getDisplayKey() ?? $form?->displayKey)
                ->setStandAloneFooter($this->getStandAloneFooter())
                ->setFieldRenderer($this->getFieldRenderer())
                ->setSectionRenderer($this->getSectionRenderer())
                ->showFormHeader($this->showFormHeader())
                ->setSectionParent($this->getSectionParent());
    }

    public function createAdminHeaderConfig(): AdminHeaderConfig
    {
        $form = $this->entityMeta()?->form;

        return new AdminHeaderConfig(
            title: $this->headerTitle(),
            breadcrumbs: $this->breadcrumbs(),
            primaryActions: $this->headerButtons(),
            headerClass: $this->formHeaderClass()
                ?: ($form?->headerClass ?? []),
            headerClassTop: $this->formHeaderClassTop()
                ?: ($form?->headerClassTop ?? []),
            headerClassBottom: $this->formHeaderClassBottom()
                ?: ($form?->headerClassBottom ?? []),
        );
    }

    protected function headerTitle(): ?string
    {
        $form = $this->entityMeta()?->form;

        return $form?->title
            ?? "{$this->entityMeta()->displayName} Manager";
    }

    protected function breadcrumbs(): array
    {
        return $this->entityMeta()->form?->breadcrumbs ?? [];
    }

    // ────────────────────────────────────────────────────────────
    // Behavior overrides (subclass responsibility, no YAML fallback)
    // ────────────────────────────────────────────────────────────

    protected function headerButtons(): array
    {
        return [];
    }

    protected function getdisplayKey(): ?string
    {
        return null;
    }

    protected function formHeaderClass(): array
    {
        $form = $this->entityMeta()?->form;
        return $form?->headerClass ?? [];
    }

    protected function formHeaderClassTop(): array
    {
        $form = $this->entityMeta()?->form;
        return $form?->headerClassTop ?? [];
    }

    protected function formHeaderClassBottom(): array
    {
        $form = $this->entityMeta()?->form;
        return $form?->headerClassBottom ?? [];
    }

    // ────────────────────────────────────────────────────────────
    // YAML-fillable overrides (return null/[] to defer to EntityMeta)
    // ────────────────────────────────────────────────────────────

    protected function formKey(): string
    {
        return 'formKey';
    }

    // ────────────────────────────────────────────────────────────
    // Metadata access
    // ────────────────────────────────────────────────────────────

    protected function entityMeta(): ?EntityMeta
    {
        $entityKey = $this->entityKey();
        if ($entityKey === null) {
            return null;
        }
        return $this->cachedMeta ??= $this->entityMetaRegistry->get(
            $entityKey,
            $this->getBlockType(),
        );
    }

    protected function entityDescriptor(): ?EntityDescriptor
    {
        $meta = $this->entityMeta();
        if ($meta === null) {
            return null;
        }

        return new EntityDescriptor(
            key: $meta->key->value,
            displayName: $meta->displayName,
            plural: $meta->plural,
            basePath: $meta->basePath,
        );
    }

    // ────────────────────────────────────────────────────────────
    // Subclass contract
    // ────────────────────────────────────────────────────────────

    protected function entityKey(): ?EntityKey
    {
        return null;
    }

    protected function getBlockType(): ?BlockType
    {
        return null;
    }

    protected function defaultSectionTitle(): ?string
    {
        return null;
    }

    protected function defaultSectionIcon(): ?string
    {
        return null;
    }

    protected function submitText(): ?string
    {
        return null;
    }

    protected function submitIcon(): ?string
    {
        return null;
    }

    /** @return array<string, mixed> */
    protected function customAttributes(): array
    {
        return [];
    }

    /** @return string[] */
    protected function formClass(): array
    {
        return [];
    }

    protected function formId(): ?string
    {
        return null;
    }

    protected function formName(): ?string
    {
        return null;
    }

    protected function footerClass(): array
    {
        return [];
    }

    protected function showProgressBar(): bool
    {
        return false;
    }

    protected function defaultInputLayoutName(): ?string
    {
        return null;
    }

    /** @return string[] */
    protected function getFormContainerClass(): array
    {
        return [];
    }

    protected function getEnumClass(): ?string
    {
        return null;
    }

    protected function getAssets(): array
    {
        return [];
    }

    protected function getFieldLayouts(): array
    {
        return [];
    }

    protected function getFieldHandlers(): array
    {
        return [];
    }

    protected function getRenderers(): array
    {
        return [];
    }

    protected function getDropzoneRenderer(): ?DropzoneRenderer
    {
        return null;
    }

    protected function getVariationGroupRenderer(): ?VariationGroupRenderer
    {
        return null;
    }

    protected function getTabComponentConfig(): ?TabComponentConfig
    {
        return null;
    }

    protected function tabConfig(): ?TabConfig
    {
        return null;
    }

    protected function stepConfig(): ?StepConfig
    {
        return null;
    }

    protected function sectionGroupManager(): ?SectionGroupManager
    {
        return null;
    }

    protected function getLayoutBuilder(): ?FormLayoutInterface
    {
        return null;
    }

    protected function isFooterEnabled(): bool
    {
        return true;
    }

    protected function getStandAloneFooter(): bool
    {
        return false;
    }

    protected function showFormHeader(): bool
    {
        return true;
    }

    protected function getSectionParent(): ?HtmlSectionInterface
    {
        return null;
    }

    protected function formHandlerClass(): ?string
    {
        return null;
    }

    protected function validatorClass(): ?string
    {
        return null;
    }

    protected function idGenerator(): FieldIdGenerator
    {
        return new FieldIdGenerator();
    }

    // ────────────────────────────────────────────────────────────
    // Structure overrides (subclass responsibility, no YAML fallback)
    // ────────────────────────────────────────────────────────────

    /** @return string[] class-string list */
    protected function buildSections(): array
    {
        return [];
    }

    protected function getHiddenFields(): array
    {
        return [];
    }

    protected function getFields(): array
    {
        return [];
    }

    /** @return array<RegularSectionConfig|MediaSectionConfig> */
    protected function buildSectionsConfig(): array
    {
        return [];
    }

    // ────────────────────────────────────────────────────────────
    // YAML → objects helpers
    // ────────────────────────────────────────────────────────────

    /**
     * @return FormFieldConfig[]
     */
    protected function buildHiddenFieldsFromMeta(?EntityFormMeta $form): array
    {
        if ($form === null || $form->hiddenFields === []) {
            return [];
        }

        $fields = [];
        foreach ($form->hiddenFields as $spec) {
            $fields[] = FormFieldConfig::create($spec['name'], $spec['type']);
        }

        return $fields;
    }

    protected function buildAssetsFromMeta(?EntityFormMeta $form): array
    {
        return $form?->assets ?? [];
    }

    // ────────────────────────────────────────────────────────────
    // Field builder helpers (unchanged)
    // ────────────────────────────────────────────────────────────

    protected function textField(string $name, string $label, bool $required = false, ?string $placeholder = null, ?string $hint = null): FormFieldConfig
    {
        $field = FormFieldConfig::create($name, 'text')
            ->setLabel($label)
            ->setRequired($required);

        if ($placeholder) {
            $field->setPlaceholder($placeholder);
        }
        if ($hint) {
            $field->setHint($hint);
        }

        return $field;
    }

    protected function textareaField(string $name, string $label, bool $required = false, ?string $placeholder = null, ?string $hint = null, int $rows = 5): FormFieldConfig
    {
        $field = FormFieldConfig::create($name, 'textarea')
            ->setLabel($label)
            ->setRequired($required)
            ->setAttributes(['rows' => $rows]);

        if ($placeholder) {
            $field->setPlaceholder($placeholder);
        }
        if ($hint) {
            $field->setHint($hint);
        }

        return $field;
    }

    protected function selectField(string $name, string $label, array $options, bool $required = false, ?string $placeholder = null): FormFieldConfig
    {
        $field = FormFieldConfig::create($name, 'select')
            ->setLabel($label)
            ->setOptions($options)
            ->setRequired($required)
            ->setRightIcon(['icon' => 'icon-arrow-down', 'aria' => 'Dropdown arrow']);

        if ($placeholder) {
            $field->setPlaceholder($placeholder);
        }

        return $field;
    }

    protected function customSelectField(string $name, string $label, bool $required = false, bool $searchable = true, ?string $placeholder = null): FormFieldConfig
    {
        $field = FormFieldConfig::create($name, 'custom-select')
            ->setLabel($label)
            ->setRequired($required)
            ->setSearchable($searchable)
            ->setInputLayout('custom-select')
            ->setRightIcon(['icon' => 'icon-arrow-down', 'aria' => 'Dropdown arrow']);

        if ($placeholder) {
            $field->setPlaceholder($placeholder);
        }

        return $field;
    }

    protected function dropzoneField(string $name, string $label, ?string $helpText = null, bool $required = false): FormFieldConfig
    {
        $field = FormFieldConfig::create($name, 'dropzone')
            ->setLabel($label)
            ->setRequired($required);

        if ($helpText) {
            $field->setHint($helpText);
        }

        return $field;
    }

    protected function hiddenField(string $name, ?string $map = null): FormFieldConfig
    {
        $field = FormFieldConfig::create($name, 'hidden');
        if ($map) {
            $field->setMap($map);
        }
        return $field;
    }
}