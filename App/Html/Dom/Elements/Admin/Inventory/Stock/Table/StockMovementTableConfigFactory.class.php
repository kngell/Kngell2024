<?php

declare(strict_types=1);

final class StockMovementTableConfigFactory extends AbstractTableConfigFactory
{
    #[Override]
    protected function entityKey(): EntityKey
    {
        return EntityKey::STOCK_MOVEMENT;
    }

    #[Override]
    protected function expectedController(): string
    {
        return '';
    }

    protected function captionText(): string
    {
        return 'This table lists the stock movements being recorded under this event. '
            . 'Each row shows the product, quantity moved, the resulting stock level, '
            . 'and the condition of the received items.';
    }

    #[Override]
    protected function jsAttributes(): array
    {
        return array_merge(parent::jsAttributes(), [
            'data-managed-by' => 'stock-event',
        ]);
    }

    /** @return TableColumn[] */
    protected function columns(): array
    {
        $e = $this->entityDescriptor();
        $placeholder = $this->emptyPlaceholder();

        return [
            // new TableColumn(
            //     key: 'position',
            //     cellType: TableCellType::NORMAL,
            //     colClass: 'table__col--normal',
            //     label: '#',
            //     value: fn (StockMovementDto $m): string => (string) $m->getPosition(),
            // ),
            new TableColumn(
                key: 'select',
                cellType: TableCellType::START,
                colClass: 'table__col--start',
                label: 'Products',
                hasCheckbox: true,
                hasDropdown: true,
                ariaLabel: 'Select all products',
                checkboxName: $e->checkboxName(),
                thumbnail: fn (StockMovementDto $m): string => $m->getProductThumbnailUrl(),
                thumbnailAlt: fn (StockMovementDto $m): string => $m->getProductThumbnailAlt() ?: $placeholder,
                title: fn (StockMovementDto $m): string => $m->getProductName() ?: $placeholder,
                subtitle:fn (StockMovementDto $m): string => $m->getProductSku() ?: $placeholder,
            ),

            new TableColumn(
                key: 'variant',
                cellType: TableCellType::NORMAL,
                colClass: 'table__col--normal',
                label: 'Variant',
                value: fn (StockMovementDto $m): string => $m->getVariantSkuLabel(),
            ),

            new TableColumn(
                key: 'quantity',
                cellType: TableCellType::NORMAL,
                colClass: 'table__col--normal',
                label: 'Quantity',
                value: fn (StockMovementDto $m): string => $m->getQuantityLabel(),
            ),

            new TableColumn(
                key: 'stock_change',
                cellType: TableCellType::NORMAL,
                colClass: 'table__col--normal',
                label: 'Stock Change',
                value: fn (StockMovementDto $m): string => $m->getStockChangeLabel(),
            ),

            new TableColumn(
                key: 'item_condition',
                cellType: TableCellType::NORMAL,
                colClass: 'table__col--normal',
                label: 'Condition',
                value: fn (StockMovementDto $m): string => $m->getItemConditionLabel(),
            ),

            new TableColumn(
                key: 'unit_cost',
                cellType: TableCellType::NORMAL,
                colClass: 'table__col--normal',
                label: 'Unit Cost',
                value: fn (StockMovementDto $m): string => $m->getUnitCostDisplay(),
            ),

            new TableColumn(
                key: 'line_total',
                cellType: TableCellType::NORMAL,
                colClass: 'table__col--normal',
                label: 'Line Total',
                value: fn (StockMovementDto $m): string => $m->getLineTotalDisplay(),
            ),

            new TableColumn(
                key: 'action',
                cellType: TableCellType::ACTION,
                colClass: 'table__col--action',
                label: 'Action',
                ariaLabel: 'Row actions',
                idField: 'id',
                idValue: fn (StockMovementDto $m): string => (string) $m->getId(),
                actionsBuilder: fn (StockMovementDto $m): array =>
                $this->rowActions(
                    e:$m,
                    id: (string) $m->getId(),
                    confirmUrl:StockMovementLinks::CONFIRM_DELETION->value,
                    withForm: false,
                ),
                hiddenInputs: fn (StockMovementDto $m, int $rowIndex, HtmlBuilder $builder): ?AbstractHtmlComponent => $m->getHiddenInputs($rowIndex, ['id', 'product_id', 'variant_id', 'quantity', 'item_condition'], $builder),
            ),
        ];
    }
}