<?php

declare(strict_types=1);

final class CategoryFormConfigFactory extends AbstractFormConfigFactory
{
    public function __construct(
        private readonly FileMetadataService $metadataService,
        private readonly IconBuilder $iconBuilder,
        EntityMetaRegistry $entityMetaRegistry,
    ) {
        parent::__construct($entityMetaRegistry);
    }

    // ────────────────────────────────────────────────────────────
    // Behavior — genuinely per-entity
    // ────────────────────────────────────────────────────────────

    #[Override]
    protected function headerButtons(): array
    {
        $e = $this->entityDescriptor();

        return [
            new HeaderButton(
                label: 'Delete',
                action: '/admin/category-confirm-deletion/confirm',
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

    #[Override]
    protected function entityKey(): EntityKey
    {
        return EntityKey::CATEGORY;
    }

    // ────────────────────────────────────────────────────────────
    // Structure — kept here so the form shape is visible at a glance
    // ────────────────────────────────────────────────────────────

    /** @return class-string[] */
    #[Override]
    protected function buildSections(): array
    {
        return [
            CategoryBasicInformation::class,
            CategoryCanonicalInfoSection::class,
            CategoryContentSection::class,
            CategoryContentStyleSection::class,
            CategoryMediaSection::class,
            CategoryNavigationSection::class,
            CategoryOGMediaSection::class,
            CategoryOpenGraphSection::class,
            CategoryPriceRangeSection::class,
            CategorySocialMediaSection::class,
        ];
    }

    /** @return FormFieldConfig[] */
    #[Override]
    protected function getHiddenFields(): array
    {
        return [
            FormFieldConfig::create(name: 'cat_id', type: 'hidden'),
            FormFieldConfig::create(name: 'public_id', type: 'hidden'),
        ];
    }

    #[Override]
    protected function getFieldLayouts(): array
    {
        return [
            'input' => new FieldLayout(),
            'custom-select' => new CustomSelectLayout(),
        ];
    }

    #[Override]
    protected function getFieldHandlers(): array
    {
        return [
            new InputFieldHandler(),
            new TextareaFieldHandler(),
            new CustomSelectFieldHandler(),
            new DropzoneFieldHandler(
                $this->metadataService,
                $this->iconBuilder,
            ),
            new NativeSelectFieldHandler(),
            new ToggleSwitchHandler(),
        ];
    }

    #[Override]
    protected function getDropzoneRenderer(): ?DropzoneRenderer
    {
        return new DropzoneRenderer(
            $this->metadataService,
            $this->iconBuilder,
        );
    }

    #[Override]
    protected function getTabComponentConfig(): ?TabComponentConfig
    {
        return TabComponentConfig::adminForm()
            ->setContainerClass(['category-frm__tabs']);
    }

    #[Override]
    protected function sectionGroupManager(): ?SectionGroupManager
    {
        $sectionGroupManager = SectionGroupManager::create();

        return $sectionGroupManager
            ->addGroup(
                SectionGroup::create('infos-left')
                    ->setSectionKeys([
                        CategorySection::BASIC_INFOS->value,
                        CategorySection::SOCIAL_MEDIA->value,
                        CategorySection::OPEN_GRAPH->value,
                    ])
                    ->setPosition('left')
                    ->setWrapperClass(['category-frm__left']),
            )
            ->addGroup(
                SectionGroup::create('infos-right')
                    ->setSectionKeys([
                        CategorySection::MEDIA->value,
                        CategorySection::OG_MEDIA->value,
                        CategorySection::CANONICAL_INFOS->value,
                    ])
                    ->setPosition('right')
                    ->setWrapperClass(['category-frm__right']),
            )
            ->addGroup(
                SectionGroup::create('content-left')
                    ->setSectionKeys([
                        CategorySection::CONTENT_AREA->value,
                    ])
                    ->setPosition('left')
                    ->setWrapperClass(['category-frm__left']),
            )
            ->addGroup(
                SectionGroup::create('content-right')
                    ->setSectionKeys([
                        CategorySection::CONTENT_STYLE->value,
                    ])
                    ->setPosition('right')
                    ->setWrapperClass(['category-frm__right']),
            )
            ->addGroup(
                SectionGroup::create('settings-left')
                    ->setSectionKeys([
                        CategorySection::PRICE_RANGE->value,
                    ])
                    ->setPosition('left')
                    ->setWrapperClass(['category-frm__left']),
            )
            ->addGroup(
                SectionGroup::create('settings-right')
                    ->setSectionKeys([
                        CategorySection::NAVIGATION_INFOS->value,
                    ])
                    ->setPosition('right')
                    ->setWrapperClass(['category-frm__right']),
            );
    }

    #[Override]
    protected function tabConfig(): ?TabConfig
    {
        return TabConfig::create()
            ->setContentContainerClass(['category-frm__content'])
            ->setTabLabelContainerClass(['category-frm__label'])

            ->addTab(
                TabItem::create(
                    id: 'tab-basics',
                    title: 'Basic Information',
                )
                    ->setSectionGroups(['infos-left', 'infos-right'])
                    ->setState('default')
                    ->setContentClass(['category-frm__content--basics'])
                    ->setPriority(1),
            )
            ->addTab(
                TabItem::create(
                    id: 'tab-content',
                    title: 'Content Area',
                )
                    ->setSectionGroups(['content-left', 'content-right'])
                    ->setContentClass(['category-frm__content--content'])
                    ->setPriority(2),
            )
            ->addTab(
                TabItem::create(
                    id: 'tab-settings',
                    title: 'Settings',
                )
                    ->setSectionGroups(['settings-left', 'settings-right'])
                    ->setContentClass(['category-frm__content--settings'])
                    ->setPriority(3),
            );
    }

    #[Override]
    protected function buildSectionsConfig(): array
    {
        return array_merge([], []);
    }
}