<?php

declare(strict_types=1);

final class WarehouseTableConfigFactory extends AbstractTableConfigFactory
{
    use EntityDisplayTrait;

    public function __construct(HtmlSectionPresentationService $presenter, EntityMetaRegistry $entityMeta)
    {
        parent::__construct($presenter, $entityMeta);
    }

    #[Override]
    protected function entityKey(): EntityKey
    {
        return EntityKey::WAREHOUSE;
    }

    protected function getAssets(): array
    {
        return [
            'assets' => [
                'js/librairies/librairy',
                'js/backend/main/main',
                'js/backend/pages/table-list',
                'css/librairies/librairy',
                'css/backend/admin/admin',
                'css/backend/admin/pages/table-list',
                'css/backend/admin/pages/confirm-deletion',
            ],

            'sectionClass' => 'warehouse',
        ];
    }

    protected function expectedController(): string
    {
        return ListController::class;
    }

    protected function captionText(): string
    {
        return 'This table lists warehouses with their name, images, content, '
            . 'navigation, and actions. Each category row starts with a checkbox '
            . 'followed by an image and category name.';
    }

    /** @return TableColumn[] */
    protected function columns(): array
    {
        $e = $this->entityDescriptor();
        $placeholder = $this->emptyPlaceholder();

        return [
            new TableColumn(
                key: 'select',
                cellType: TableCellType::START,
                colClass: 'table__col--start',
                label: 'Warehouses',
                hasCheckbox: true,
                hasDropdown: true,
                ariaLabel: 'Select all Warehouses',
                checkboxName: $e->checkboxName(),
                thumbnail:    fn (WarehouseShow $c): string => $this->show($c, 'image_url') ?? $placeholder,
                thumbnailAlt: fn (WarehouseShow $c): string => $this->show($c, 'main_alt_text') ?: $placeholder,
                title: fn (WarehouseShow $c): string => $this->show($c, 'name') ?: $placeholder,
                subtitle: fn (WarehouseShow $c): string => $this->show($c, 'short_description') ?: $placeholder,
            ),
            new TableColumn(
                key: 'name',
                cellType: TableCellType::NORMAL,
                colClass: 'table__col--normal',
                label: 'Name',
                value: fn (WarehouseShow $c): ?string => $this->show($c, 'name') ?? $placeholder,
            ),
            new TableColumn(
                key: 'code',
                cellType: TableCellType::NORMAL,
                colClass: 'table__col--normal',
                label: 'Code',
                value: fn (WarehouseShow $c): ?string => $this->show($c, 'code'),
            ),
            new TableColumn(
                key: 'manager',
                cellType: TableCellType::NORMAL,
                colClass: 'table__col--normal',
                label: 'Managed By',
                value: fn (WarehouseShow $c): ?string => $this->show($c, 'managed_by'),
            ),
            new TableColumn(
                key: 'city',
                cellType: TableCellType::NORMAL,
                colClass: 'table__col--normal',
                label: 'City',
                value: fn (WarehouseShow $c): string => $this->presenter->showField($c, 'city'),
            ),
            new TableColumn(
                key: 'country',
                cellType: TableCellType::NORMAL,
                colClass: 'table__col--normal',
                label: 'Country',
                value: fn (WarehouseShow $c): string => $this->presenter->showRelated($c, 'country', 'name'),
            ),
            new TableColumn(
                key: 'action',
                cellType: TableCellType::ACTION,
                colClass: 'table__col--action',
                label: 'Action',
                ariaLabel: 'Actions',
                idField: 'id',
                idValue: fn (WarehouseShow $c): string => $this->presenter->showField($c, 'id'),
                actionsBuilder: fn (WarehouseShow $c): array => $this->rowActions($c, $this->show($c, 'id'), WarehouseLinks::CONFIRM_DELETION->value),
            ),
        ];
    }
}