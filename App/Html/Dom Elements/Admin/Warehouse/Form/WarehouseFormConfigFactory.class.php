<?php

declare(strict_types=1);

final class WarehouseFormConfigFactory extends AbstractFormConfigFactory
{
    public function __construct(
        private IconBuilder $iconBuilder,
        private FileMetadataService $metadataService,
        private WarehouseSectionConfigBuilder $sectionBuilder,
        EntityMetaRegistry $entityMeta,
    ) {
        parent::__construct($entityMeta);
    }

    #[Override]
    public function headerTitle(): string
    {
        return 'Warehouse Manager';
    }

    #[Override]
    public function breadcrumbs(): array
    {
        return ['Dashboard', 'Inventory', 'Warehouse'];
    }

    #[Override]
    public function headerButtons(): array
    {
        $e = $this->entityDescriptor();
        return [
            new HeaderButton(
                label: 'Delete',
                action: '/admin/warehouse-confirm-deletion/confirm',
                formName: "{$e->key}_delete_form",
                ariaLabel: 'Delete',
                style: 'danger',
                icon: 'icon-delete',
                type: 'submit',
                requiresEditMode: true,
                requiresEntityId: true,
                size: 'md-compact',
            ),
            new HeaderButton(
                label: 'Add New',
                action: $e->path('add/'),
                formName: "{$e->key}_add_form",
                ariaLabel: 'Add New',
                style: 'primary',
                icon: 'icon-plus',
                type: 'submit',
                requiresEditMode: false,
                requiresEntityId: false,
                size: 'md-compact',
            ),
        ];
    }

    public function buildSectionsConfig(): array
    {
        return array_merge(
            $this->getRegularConfig(),
            $this->getMediaConfig(),
        );
    }

    #[Override]
    protected function entityKey(): EntityKey
    {
        return EntityKey::WAREHOUSE;
    }

    #[Override]
    protected function getdisplayKey(): ?string
    {
        return 'mainForm';
    }

    protected function getRegularConfig(): array
    {
        return $this->sectionBuilder->buildRegularConfig();
    }

    protected function getMediaConfig(): array
    {
        return $this->sectionBuilder->buildMediaConfig();
    }

    protected function getHiddenFields(): array
    {
        return [
            FormFieldConfig::create(
                name: 'id',
                type: 'hidden',
            ),
        ];
    }

    protected function getAssets(): array
    {
        return [
            'assets' => [
                'js/librairies/librairy',
                'js/backend/main/main',
                'js/backend/pages/warehouse-main',
                'css/librairies/librairy',
                'css/backend/admin/admin',
                'css/backend/admin/pages/warehouse',
                'css/backend/admin/pages/confirm-deletion',
            ],

            'sectionClass' => 'warehouse',
        ];
    }

    protected function getFormContainerClass(): array
    {
        return ['warehouse__body'];
    }

    protected function getFooterClass(): array
    {
        return ['warehouse__footer'];
    }

    protected function isShowProgressBar(): bool
    {
        return true;
    }

    protected function formId(): string
    {
        return 'warehouse-form-id';
    }

    protected function formName(): string
    {
        return 'warehouse-form';
    }

    /** @return string[] */
    protected function formClass(): array
    {
        return ['warehouse-form'];
    }

    protected function getFormKey(): ?string
    {
        return 'warehouseForm';
    }

    protected function defaultInputLayoutName(): ?string
    {
        return 'input';
    }

    protected function getFieldLayouts(): array
    {
        return [
            'input' => new FieldLayout(),
            'checkbox' => new FieldCheckboxLayout(),
        ];
    }

    protected function getFieldHandlers(): array
    {
        return [
            new InputFieldHandler(),
            new TextareaFieldHandler(),
            new DropzoneFieldHandler(
                $this->metadataService,
                $this->iconBuilder,
            ),
            new NativeSelectFieldHandler(),
            new ToggleSwitchHandler(),
        ];
    }

    protected function getDropzoneRenderer(): ?DropzoneRenderer
    {
        return new DropzoneRenderer(
            $this->metadataService,
            $this->iconBuilder,
        );
    }

    #[Override]
    protected function entityDescriptor(): EntityDescriptor
    {
        return new EntityDescriptor(
            key: EntityKey::WAREHOUSE->value,
            displayName: 'Warehouse Section',
            plural: 'warehouses',
            basePath: '/admin/warehouse-page',
        );
    }

    #[Override]
    protected function defaultSectionIcon(): string
    {
        return 'icon-edit';
    }

    #[Override]
    protected function customAttributes(): array
    {
        return [
            'data-validate' => 'true',
            'data-validation-rules' => 'warehouseRules',
            'data-form-type' => 'warehouse',
        ];
    }

    #[Override]
    protected function defaultSectionTitle(): ?string
    {
        return null;
    }

    #[Override]
    protected function submitText(): string
    {
        return 'Save Warehouse';
    }

    #[Override]
    protected function submitIcon(): string
    {
        return 'icon-save';
    }

    protected function sectionGroupManager(): ?SectionGroupManager
    {
        $sectionGroupManager = SectionGroupManager::create();

        return $sectionGroupManager
          ->addGroup(
              SectionGroup::create('left-content')
                  ->setSectionKeys([WarehouseSections::BASIC_INFO->value])
                  ->setPosition('left')
                  ->setWrapperClass(['warehouse-form__left']),
          )
          ->addGroup(
              SectionGroup::create('right-content')
                  ->setSectionKeys([WarehouseSections::ADDRESS->value])
                  ->setPosition('right')
                  ->setWrapperClass(['warehouse-form__right']),
          )->addGroup(
              SectionGroup::create('settings')
                  ->setSectionKeys([WarehouseSections::SETTINGS->value])
                  ->setPosition('full')
                  ->setWrapperClass(['warehouse-form__full']),
          );
    }

    protected function tabConfig(): ?TabConfig
    {
        return TabConfig::create()
            ->setContentContainerClass(['warehouse-form__content'])
             ->setTabLabelContainerClass(['warehouse-form__tabs'])

            // Tab 1: Basic Information
            ->addTab(
                TabItem::create(
                    id: 'tab-basics',
                    title: 'Basic Information',
                )
                    ->setSectionGroups(['left-content', 'right-content'])
                    ->setState('default')
                    ->setContentClass(['warehouse-form__content--basics'])
                    ->setPriority(1),
            )

            // Tab 2: Warehouse Settings
            ->addTab(
                TabItem::create(
                    id:'tab-settings',
                    title: 'Settings & Status',
                )
                    ->setSectionGroups(['settings'])
                    ->setContentClass(['warehouse-form__content--settings'])
                    ->setPriority(2),
            );
    }
}