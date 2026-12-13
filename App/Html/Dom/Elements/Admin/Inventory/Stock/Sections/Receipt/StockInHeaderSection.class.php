<?php

declare(strict_types=1);

class StockInHeaderSection extends BaseRegularSection
{
    protected SectionLayout $layoutType = SectionLayout::LAYOUT_CUSTOM_ROWS;

    public function __construct(
        HtmlBuilder $builder,
        IconBuilder $iconBuilder,
        private readonly WarehouseOptionsService $warehouseOptionService,
        private readonly UserOptionsService $userOptionService,
        FormSectionHeader $header,
    ) {
        parent::__construct($builder, $iconBuilder, $header);
    }

    #[Override]
    public function getKey(): string
    {
        return StockInSectionKeys::HEADER->value;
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
                    'hint' => 'Source document type for this event',
                    'error' => '',
                ]),

            FormFieldConfig::create(
                name: 'reference_number',
                type: 'text',
            )->setLabel('Reference Number')
                ->setPlaceholder(' ')
                ->setRequired()
                ->setFooter([
                    'hint' => 'PO number, RMA number, or transfer reference',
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
        return RegularSectionConfig::create('header', 'Event Details')
          ->setSectionTag('fieldset')
          ->setSectionClass(['form-section--fieldset'])
          ->setSubtitle('Identify the source document and the warehouse affected by this event.')
          ->setIcon('icon-stock')
          ->setRowIndicesConfig([
              ['indices' => [0, 1, 2], 'class' => ['form-grid', 'form-grid--three-columns']],
              ['indices' => [3, 4, 5], 'class' => ['form-grid', 'form-grid--three-columns']],
              ['indices' => [6], 'class' => ['form-grid']],
              ['indices' => [7], 'class' => ['form-grid']],
          ]);
    }
}