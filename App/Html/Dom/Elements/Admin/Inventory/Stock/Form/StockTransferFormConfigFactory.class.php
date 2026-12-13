<?php

declare(strict_types=1);

final class StockTransferFormConfigFactory extends AbstractStockEventFormConfigFactory
{
    public function __construct(
        IconBuilder $iconBuilder,
        FileMetadataService $metadataService,
        EntityMetaRegistry $entityMeta,
    ) {
        parent::__construct($iconBuilder, $metadataService, $entityMeta);
    }

    #[Override]
    public function headerButtons(): array
    {
        $e = $this->entityDescriptor();
        return [
            new HeaderButton(
                label: 'Delete',
                action: '/admin/stock_event-confirm-deletion/confirm',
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

    public function buildSections(): array
    {
        return [
            StockTransfersHeaderSection::class,
            // StockTransfersMovementsSection::class,
            // StockTransfersQualitySection::class,
            // StockTransfersMediaSection::class,
        ];
    }

    #[Override]
    protected function eventType(): StockEventType
    {
        return StockEventType::TRANSFER;
    }

    #[Override]
    protected function getdisplayKey(): string
    {
        return 'mainForm';
    }

    protected function sectionGroupManager(): SectionGroupManager
    {
        return SectionGroupManager::create()
          ->addGroup(
              SectionGroup::create('header')
                  ->setSectionKeys([StockTransferSectionKeys::HEADER->value])
                  ->setPosition('full')
                  ->setWrapperClass(['content-wrapper']),
          )->addGroup(
              SectionGroup::create('movements')
                  ->setSectionKeys([StockTransferSectionKeys::MOVEMENTS->value])
                  ->setPosition('full')
                  ->setWrapperClass(['content-wrapper']),
          );
        //   ->addGroup(
        //       SectionGroup::create('quality')
        //           ->setSectionKeys([StockTransferSectionKeys::QUALITY->value])
        //           ->setPosition('left')
        //           ->setWrapperClass(['content-wrapper', 'content-wrapper--left']),
        //   )->addGroup(
        //       SectionGroup::create('media')
        //           ->setSectionKeys([StockInSections::MEDIA->value])
        //           ->setPosition('right')
        //           ->setWrapperClass(['content-wrapper', 'content-wrapper--right']),
        //   );

        //   ->addGroup(
        //       SectionGroup::create('additional')
        //           ->setSectionKeys([StockInSections::ADDITIONAL->value])
        //           ->setPosition('full')
        //           ->setWrapperClass(['content-wrapper']),
        //   );
    }

    protected function tabConfig(): TabConfig
    {
        return TabConfig::create()
            ->setContainerClass(['stock-event__tabs'])
            ->setTabLabelContainerClass(['stock-event__tabs-label'])
            ->setContentContainerClass(['stock-event__tabs-content'])
            ->addTab(
                TabItem::create(
                    id: 'tab-header',
                    title: 'Header',
                )->setSectionGroups(['header'])
                ->setContentClass(['stock-event__tabs-content--header'])
                ->setState('default'),
            )->addTab(
                TabItem::create(
                    id:'tab-movements',
                    title: 'Movements',
                )->setSectionGroups(['movements'])
                ->setContentClass(['stock-event__tabs-content--movements'])
                ->setPriority(1),
            )->addTab(
                TabItem::create(
                    id:'tab-quality',
                    title: 'Quality',
                )->setSectionGroups(['quality', 'media'])
                ->setContentClass(['stock-event__tabs-content--quality'])
                ->setPriority(2),
            );

        // ->addTab(
        //     TabItem::create(
        //         id:'tab-additional',
        //         title: 'Additional Infos',
        //     )->setSectionGroups(['additional'])
        //     ->setContentClass(['stock-event__tabs-content--notes'])
        //     ->setPriority(2),
        // );
    }
}