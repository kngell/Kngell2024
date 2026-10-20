<?php

declare(strict_types=1);

final class StockLevelRepository extends Repository
{
    /**
     * SELECT the row for (product, variant, warehouse) WITH a FOR UPDATE lock.
     * The caller must already be inside a transaction.
     *
     * Returns void — the actual rows are pulled from the query builder
     * by the model/context layer.
     */
    public function lockForUpdate(
        int $productId,
        ?int $variantId,
        int $warehouseId,
    ): void {
        $qb = $this->em->createQueryBuilder();

        $select = $qb
            ->select('*')
            ->from('stock_level')
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->forUpdate();

        if ($variantId === null) {
            $select->whereNull('variant_id');
        } else {
            $select->where('variant_id', $variantId);
        }

        $select->forUpdate();
        $select->limit(1);
        $select->build();
    }
}