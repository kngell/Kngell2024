<?php

declare(strict_types=1);

final class StockInMovementsSection extends BaseFieldSection
{
    protected SectionLayout $layoutType = SectionLayout::LAYOUT_GRID_FOUR_COLUMNS;
    private ?int $currentEventId = null;
    private array $movements = [];
    private array $impactSummary = [];

    public function __construct(
        HtmlBuilder $builder,
        IconBuilder $iconBuilder,
        private readonly ButtonBuilder $buttonBuilder,
        private readonly StockMovementTableConfigFactory $tableFactory,
        private readonly FormSectionHeader $header,
        private readonly StockEventService $stockEventService,
        private readonly TableComponentFactory $tableComponentFactory,
        private readonly FormValueIdExtractorInterface $idExtractor,
        private readonly ProductOptionsService $productOptionsService,
    ) {
        parent::__construct($builder, $iconBuilder);
    }

    #[Override]
    public function getConfig(array $formValues = []): array
    {
        $this->currentEventId = $this->idExtractor->extract($formValues);
        $hasValue = !empty($formValues['product_id'] ?? null);

        if (empty($this->movements)) {
            $response = $this->stockEventService->get((string) $this->currentEventId);

            if ($response instanceof StockEventResponse) {
                $this->movements = $response->getChildReadModels();
                $this->impactSummary = $response->getImpactSummary();
            }
        }

        $productField = FormFieldConfig::create(
            name: 'movements[add][product_id]',
            type: 'custom-select',
            populate: false,
        )->setLabel('Search Product')
            ->setPlaceholder(' ')
            ->setSearchPlaceholder('Search products...')
            ->setSearchable(true)
            ->setOptions($this->productOptionsService->getActiveOptions())
            ->setAttributes([
                'data-product-trigger' => Presence::of('data-product-trigger'),
                'data-search-url' => '/admin/product-search/search',
                'data-field-name' => 'movements[add][product_id]',
                'data-has-value' => $hasValue,
                'data-multiple' => 'false',
                'aria-required' => 'true',
                'aria-labelledby' => 'label-product',
            ])
            ->setRequired()
            ->withRightIcon()
            ->setHasValue($hasValue)
            ->setFooter([
                'hint' => 'Type to search by name or SKU',
                'error' => '',
            ]);
        $variantField = FormFieldConfig::create(
            name: 'movements[add][variant_id]',
            type: 'hidden',
            populate: false,
        )->setClass(['variant-id']);
        $qtyField = FormFieldConfig::create(
            name: 'movements[add][quantity]',
            type: 'number',
            populate: false,
        )->setLabel('Quantity')
                ->setPlaceholder(' ')
                ->setRequired()
                ->setAttributes(['min' => 1])
                ->setFooter(['error' => '']);
        $condField = FormFieldConfig::create(
            name: 'movements[add][item_condition]',
            type: 'select',
            populate: false,
        )->setLabel('Condition')
                ->setOptions(StockItemCondition::getOptions())
                ->setRequired()
                ->setPlaceholder(' ')
                ->withRightIcon()
                ->setFooter(['error' => '']);

        $commitedProductField = FormFieldConfig::create(
            name: 'movements[__INDEX__][product_id]',
            type: 'custom-select',
            populate: false,
        )->setLabel('Search Product')
            ->setPlaceholder(' ')
            ->setSearchPlaceholder('Search products...')
            ->setSearchable(true)
            ->setOptions([])
            ->setAttributes([
                'data-product-trigger' => Presence::of('data-product-trigger'),
                'data-search-url' => '/admin/product-search/search',
                'data-field-name' => 'movements[__INDEX__][product_id]',
                'data-has-value' => false,
                'data-multiple' => 'false',
                'aria-required' => 'true',
            ])
            ->setRequired()
            ->withRightIcon()
            ->setHasValue($hasValue)
            ->setFooter([
                'hint' => 'Type to search by name or SKU',
                'error' => '',
            ]);
        $committedVariantField = FormFieldConfig::create(
            name: 'movements[__INDEX__][variant_id]',
            type: 'hidden',
            populate: false,
        )->setClass(['variant-id']);

        $committedQtyField = FormFieldConfig::create(
            name: 'movements[__INDEX__][quantity]',
            type: 'number',
            populate: false,
        )->setLabel('Quantity')
                ->setPlaceholder(' ')
                ->setRequired()
                ->setAttributes(['min' => 1])
                ->setFooter(['error' => '']);

        $commitedCondField = FormFieldConfig::create(
            name: 'movements[__INDEX__][item_condition]',
            type: 'select',
            populate: false,
        )->setLabel('Condition')
                ->setOptions(StockItemCondition::getOptions())
                ->setRequired()
                ->setPlaceholder(' ')
                ->withRightIcon()
                ->setFooter(['error' => '']);

        return [$productField, $variantField, $qtyField, $condField, $commitedProductField, $committedVariantField, $committedQtyField, $commitedCondField];
    }

    #[Override]
    public function getKey(): string
    {
        return StockInSectionKeys::MOVEMENTS->value;
    }

    #[Override]
    public function getSectionLayout(
        array $fields,
        string $sectionKey,
        HtmlBuilder $form,
    ): AbstractHtmlComponent {
        $splitter = new FlexibleArraySplitter($fields);
        $splitter->split(['draftRow' => 4, 'committedRow' => 4]);

        $draftFields = array_merge(
            $splitter->get('draftRow'),
            [$this->rowActions(isAddSlot: true)],
        );

        $committedFields = array_merge(
            $splitter->get('committedRow'),
            [$this->rowActions(isAddSlot: false)],
        );

        $sectionHeader = $this->header->add(
            title: 'Stock Movements',
            subtitle: 'Each line becomes one stock movement under this event.',
            headerClass: ['form-section__header'],
            icon: new IconConfig(icon: 'icon-stock', ariaLabel: 'Movements'),
            showRequired: false,
            tag: 'legend',
        );

        return $form->tag('fieldset')->class(
            'form-section',
            'form-section--fieldset',
            'form-section--movements',
        )->attribute('data-stock-movements-section', 'true')->add(
            $sectionHeader->build(),
            $this->getBodySection($draftFields),
            $this->templateRow($committedFields),
        );
    }

    public function getFieldMapping(array $formValues = []): array
    {
        $sourcePrefix = 'movements';

        return [
            "{$sourcePrefix}.*.product.id" => 'movements.*.product_id',
            "{$sourcePrefix}.*.variant.id" => 'movements.*.variant_id',
            "{$sourcePrefix}.*.quantity" => 'movements.*.quantity',
            "{$sourcePrefix}.*.item_condition" => 'movements.*.item_condition',
        ];
    }

    private function getBodySection(array $draftFields): AbstractHtmlComponent
    {
        $html = $this->htmlBuilder;

        $body = $html->tag('div')->class('form-section__body');

        if (!empty($this->impactSummary)) {
            $body->add($this->renderImpactSummary());
        }

        $body->add(
            $html->div()->class('movements-draft')
                ->attr('data-movements-draft', 'true')
                ->add($this->draftRow($draftFields)),
        );

        if (!empty($this->movements)) {
            $tableComponent = $this->tableComponentFactory->create(
                config: TableComponentConfig::create()
                    ->addTableWrapperClass('receive-movements-list')
                    ->withoutFlashRenderer(),
                tableFactory: $this->tableFactory,
            );

            $body->add(
                $html->div()->class('movements-region')
                    ->attr('data-movements-region', 'true')
                    ->add($tableComponent->build($this->movements)),
            );
        }

        return $body;
    }
    // private function getBodySection(array $draftFields): AbstractHtmlComponent
    // {
    //     $html = $this->htmlBuilder;

    //     $body = $html->tag('div')->class('form-section__body')->add(
    //         $html->div()->class('movements-draft')
    //             ->attr('data-movements-draft', 'true')
    //             ->add($this->draftRow($draftFields)),
    //     );

    //     // Saved table — only if movements exist
    //     if (!empty($this->movements)) {
    //         $tableComponent = $this->tableComponentFactory->create(
    //             config: TableComponentConfig::create()
    //                 ->addTableWrapperClass('receive-movements-list')
    //                 ->withoutFlashRenderer(),
    //             tableFactory: $this->tableFactory,
    //         );

    //         $body->add(
    //             $html->div()->class('movements-region')
    //                 ->attr('data-movements-region', 'true')
    //                 ->add($tableComponent->build($this->movements)),
    //         );
    //     }

    //     return $body;
    // }
    private function renderImpactSummary(): AbstractHtmlComponent
    {
        $html = $this->htmlBuilder;

        $card = $html->div()
            ->class('movements-impact-summary')
            ->attr('data-impact-summary', 'true')
            ->add(
                $html->tag('h6')
                    ->class('movements-impact-summary__title')
                    ->content('Receipt Impact'),
            );

        $list = $html->tag('ul')->class('movements-impact-summary__list');

        foreach ($this->impactSummary as $item) {
            $variantSuffix = $item['variant_label'] !== null
                ? ' (' . $item['variant_label'] . ')'
                : '';

            $list->add(
                $html->tag('li')
                    ->class('movements-impact-summary__item')
                    ->add(
                        $html->tag('span')
                            ->class('movements-impact-summary__product')
                            ->content($item['product_name'] . ' (' . $item['product_sku'] . ')' . $variantSuffix),
                        $html->tag('span')
                            ->class('movements-impact-summary__transition')
                            ->content($item['transition_label']),
                        $html->tag('span')
                            ->class('movements-impact-summary__delta')
                            ->content('(' . $item['delta_label'] . ')'),
                    ),
            );
        }

        $card->add($list);
        $card->add(
            $html->tag('p')
                ->class('movements-impact-summary__disclaimer')
                ->content('Based on current stock level.'),
        );

        return $card;
    }

    private function draftRow(array $fields): AbstractHtmlComponent
    {
        $form = $this->htmlBuilder;
        return $form->div()->class('movement-draft-row', 'is-add-slot')
            ->attr('data-movement-row', true)
            ->attr('data-movement-slot', 'add')
            ->add(
                $form->div()->class('form-grid', 'form-grid--four-columns')->add(
                    ...$fields,
                ),
            );
    }

    /**
     * @param AbstractHtmlComponent[] $fields
     *
     * @return AbstractHtmlComponent
     */
    private function templateRow(array $fields): AbstractHtmlComponent
    {
        $form = $this->htmlBuilder;
        return $form->tag('template')
            ->id('movement-committed-row-template')->add(
                $form->div()->class('movement-draft-row', 'is-committed')
                    ->attr('data-movement-row', true)
                    ->attr('data-movement-slot', 'committed')
                    ->attr('data-movement-index', '__INDEX__')
                    ->add(
                        $form->div()->class('form-grid', 'form-grid--four-columns')->add(
                            ...$fields,
                        ),
                    ),
            );
    }

    private function rowActions(bool $isAddSlot): AbstractHtmlComponent
    {
        $html = $this->htmlBuilder;

        $icon = $isAddSlot ? 'icon-plus' : 'icon-delete';
        $label = $isAddSlot ? 'Add this line' : 'Remove this line';
        $attrName = $isAddSlot ? 'data-commit-add-slot' : 'data-remove-draft-row';

        $button = $this->buttonBuilder->fresh()->iconOnly(
            new IconConfig(icon: $icon, aria: ['label', $label]),
        )->add(
            type: 'button',
            buttonArialLabel: $label,
            buttonSize: 'md',
            buttonStyle: $isAddSlot ? 'primary' : 'secondary',
            buttonClass: ['movement-draft-row__action'],
            attributes: [$attrName => true],
        );

        return $html->div()->class('receive-movement-row__actions')->add(
            $button->build(),
        );
    }
}