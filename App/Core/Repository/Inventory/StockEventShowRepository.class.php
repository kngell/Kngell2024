<?php

declare(strict_types=1);

class StockEventShowRepository extends Repository
{
    protected const array COLUMN_MAPS = [
        'stock_event' => [
            'id', 'stock_event_type', 'stock_reference_type', 'reference_number', 'occurred_at', 'notes', 'metadata', 'event_status', 'created_at', 'updated_at',
        ],
        'stock_receipt' => [
            'st_receipt_id', 'quality_status', 'inspection_date', 'quality_notes', 'attachment_path', 'created_at', 'updated_at',
        ],
        'warehouse' => [
            'id', 'name', 'code', 'address_line1', 'address_line2', 'city', 'state', 'postal_code', 'country_id', 'phone', 'email', 'managed_by', 'is_active', 'is_primary',
        ],
        'stock_movement.warehouse' => [
            'id', 'name', 'code', 'address_line1', 'address_line2', 'city', 'state', 'postal_code', 'country_id', 'phone', 'email', 'managed_by', 'is_active', 'is_primary',
        ],
        'user' => ['user_id', 'first_name', 'last_name', 'user_name', 'display_name', 'email', 'phone'],
        'stock_movement' => [
            'id', 'product_id', 'variant_id', 'warehouse_id', 'movement_type', 'quantity', 'previous_quantity', 'new_quantity', 'reason', 'metadata', 'created_at', 'updated_at',
        ],
        'product' => [
            'pdt_id', 'public_id', 'sku', 'slug', 'name', 'short_description', 'stock_quantity', 'main_image', 'alt_text', 'product_weight', 'product_dimension',
        ],
    ];

    public function findOneBy(array $conditions = [], array $columns = []): void
    {
        if ($this->isArray($conditions)) {
            try {
                $qb = $this->em->createQueryBuilder();

                $mode = $this->extractModeFromConditions($conditions);
                $baseConditions = $this->buildModeConditions($conditions, $mode);
                $baseConditions = $this->removeModeFlags($baseConditions);

                $select = $this->buildQuery($baseConditions, null, $qb);
                $select->build();
                // $this->debugSql($qb);
            } catch (Throwable $th) {
                throw $th;
            }
        }
    }

    private function buildQuery(array $conditions, ?array $columns, SqlCompositeQueryBuilderInterface $qb): SqlSelectQueryBuilderInterface
    {
        $selectedColumns = $columns ?? $this->getAllColumns();

        $select = $qb->selectWithAlias($selectedColumns)
            ->distinct()
            ->from('stock_event')
            ->innerJoin('warehouse')->on('warehouse_id', 'warehouse.id')
            ->leftJoin('user')->on('performed_by', 'user.user_id')
            ->leftjoin('stock_receipt')->on('id', 'stock_receipt.stock_event_id')
            ->leftJoin('stock_movement')->on('id', 'stock_movement.stock_event_id')
            ->leftJoin('stock_movement.product')->on('product.pdt_id', 'stock_movement.product_id')
            ->leftJoin('stock_movement.warehouse')->on('stock_movement.warehouse_id', 'warehouse.id');
        if (!empty($conditions)) {
            $this->applyMixedConditions($select, $conditions);
        }

        return $select->orderBy('stock_movement.created_at DESC', 'stock_movement.id DESC');
    }
}