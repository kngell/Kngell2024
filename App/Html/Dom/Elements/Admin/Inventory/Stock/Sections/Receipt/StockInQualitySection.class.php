<?php

declare(strict_types=1);

class StockInQualitySection extends BaseRegularSection
{
    protected SectionLayout $layoutType = SectionLayout::LAYOUT_CUSTOM_ROWS;

    public function __construct(HtmlBuilder $builder, IconBuilder $iconBuilder, FormSectionHeader $header)
    {
        parent::__construct($builder, $iconBuilder, $header);
    }

    #[Override]
    public function getKey(): string
    {
        return StockInSectionKeys::QUALITY->value;
    }

    #[Override]
    protected function getFieldsConfig(array $formValues = []): array
    {
        return [
            FormFieldConfig::create(
                name: 'quality_status',
                type: 'select',
            )->setLabel('Quality Status')
                ->setOptions(StockQualityStatus::getOptions())
                ->setPlaceholder(' ')
                ->setRequired()
                ->withRightIcon()
                ->setMap('stock_receipt.quality_status')
                ->setFooter([
                    'hint' => 'Overall quality of this receipt',
                    'error' => '',
                ]),

            FormFieldConfig::create(
                name: 'inspection_date',
                type: 'date',
            )->setLabel('Inspection Date')
                ->setPlaceholder(' ')
                ->setRequired()
                ->setMap('stock_receipt.inspection_date')
                ->setFooter(['error' => '']),

            FormFieldConfig::create(
                name: 'quality_notes',
                type: 'textarea',
            )->setLabel('Quality Notes')
                ->setPlaceholder(' ')
                ->setAttributes([
                    'rows' => 5,
                    'maxlength' => 500,
                ])
                ->setMap('stock_receipt.quality_notes')
                ->setFooter([
                    'hint' => 'Defects or special notes',
                    'error' => '',
                    'counter' => '0/500',
                ]),
        ];
    }

    protected function getSectionConfigs(array $formValues = []): RegularSectionConfig|array
    {
        return RegularSectionConfig::create('header', 'Receipt Quality Inspection')
          ->setSectionTag('fieldset')
          ->setSectionClass(['form-section--fieldset'])
          ->setSubtitle('Quality data specific to this receipt.')
          ->setIcon('icon-stock')
          ->setRowIndicesConfig([
              ['indices' => [0, 1], 'class' => ['form-row', 'horizontal']],
              ['indices' => [2], 'class' => ['form-row']],
          ]);
    }
}