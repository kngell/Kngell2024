<?php

declare(strict_types=1);

class StockTransfersHeaderSection extends BaseRegularSection
{
    protected SectionLayout $layoutType = SectionLayout::LAYOUT_CUSTOM_ROWS;

    public function __construct(
        HtmlBuilder $builder,
        IconBuilder $iconBuilder,
        FormSectionHeader $header,
        private readonly WarehouseOptionsService $warehouseOptionService,
        private readonly UserOptionsService $userOptionService,
    ) {
        parent::__construct($builder, $iconBuilder, $header);
    }

    #[Override]
    public function getKey(): string
    {
        return StockTransferSectionKeys::HEADER->value;
    }

    #[Override]
    protected function getFieldsConfig(array $formValues = []): array
    {
        return [
            FormFieldConfig::create(
                name: 'stock_reference_type',
                type: 'select',
            )->setLabel('Reference Type')
              ->setOptions(StockReferenceType::getGroupedOptions())
              ->setPlaceholder(' ')
              ->setRequired()
              ->withRightIcon()
              ->setFooter([
                  'hint' => 'Choose the type of reference for this transfer',
                  'error' => '',
              ]),

            FormFieldConfig::create(
                name: 'reference_number',
                type: 'text',
            )->setLabel('Reference Number')
                ->setPlaceholder(' '),
            FormFieldConfig::create(
                name: 'from_warehouse',
                type: 'select',
            )->setLabel('From Warehouse')
                ->setOptions($this->warehouseOptionService->getActiveOptions())
                ->setPlaceholder(' ')
                ->setRequired()
                ->withRightIcon()
                ->setFooter([
                    'hint' => 'Choose warehouse to transfer stock from',
                    'error' => '',
                ]),
            FormFieldConfig::create(
                name: 'to_warehouse',
                type: 'select',
            )->setLabel('To Warehouse')
                ->setOptions($this->warehouseOptionService->getActiveOptions())
                ->setPlaceholder(' ')
                ->setRequired()
                ->withRightIcon()
                ->setFooter([
                    'hint' => 'Choose warehouse to transfer stock to',
                    'error' => '',
                ]),

            FormFieldConfig::create(
                name: 'warehouse_id',
                type: 'select',
            )->setLabel('Warehouse')
                ->setOptions($this->warehouseOptionService->getActiveOptions())
                ->setRequired()
                ->setPlaceholder(' ')
                ->withRightIcon()
                ->setMap('warehouse.id')
                ->setFooter([
                    'hint' => 'Where the stock will be recorded',
                    'error' => '',
                ]),

            FormFieldConfig::create(
                name: 'performed_by',
                type: 'select',
            )->setLabel('Performed By')
                ->setPlaceholder(' ')
                ->setOptions($this->userOptionService->getActiveOptions())
                ->withRightIcon()
                ->setMap('performed_by.user_id'),

            FormFieldConfig::create(
                name: 'occurred_at',
                type: 'date',
            )->setLabel('Occurred At')
                ->setPlaceholder(' ')
                ->setRequired()
                ->setFooter([
                    'hint' => 'When the stock was physically received',
                    'error' => '',
                ]),

            FormFieldConfig::create(
                name: 'event_status',
                type: 'select',
            )->setLabel('Event Status')
                ->setPlaceholder(' ')
                ->setOptions(StockEventStatus::getOptions())
                ->withRightIcon(),
            FormFieldConfig::create(
                name: 'notes',
                type: 'textarea',
            )->setLabel('Notes')
                ->setPlaceholder(' ')
                ->setRows(5),
        ];
    }

    protected function getSectionConfigs(array $formValues = []): RegularSectionConfig|array
    {
        return RegularSectionConfig::create('header', 'Stock Transfer')
          ->setSectionTag('fieldset')
          ->setSectionClass(['form-section--fieldset'])
          ->setSubtitle('Transfer stock between warehouses')
          ->setIcon('icon-stock')
          ->setRowIndicesConfig([
              ['indices' => [0, 1], 'class' => ['form-grid', 'form-grid--two-columns']],
              ['indices' => [2, 3], 'class' => ['form-grid', 'form-grid--two-columns']],
              ['indices' => [4], 'class' => ['form-grid']],
              ['indices' => [5], 'class' => ['form-grid']],
          ]);
    }
}