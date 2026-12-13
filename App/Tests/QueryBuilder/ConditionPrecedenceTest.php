<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Hand-written fluent chains must follow SQL precedence (NOT > AND > XOR > OR):
 * ConditionGroupBuilder folds the flat operand list, so the segmenter is not involved.
 * Needs MySQL / MariaDB (XOR). Aliases (s, w) are the ones TablesAliasHelper generates.
 */
final class ConditionPrecedenceTest extends TestCase
{
    private StockItemModel $model;

    protected function setUp(): void
    {
        $this->model = App::getInstance()->get(StockItemModel::class);
    }

    public function test_on_chain_follows_sql_precedence(): void
    {
        $sql = $this->model->getQueryBuilder()
            ->select('id')
            ->from('stock_items')
            ->innerJoin('warehouses')
                ->on('warehouse_id', 'warehouses.id')
                ->andOn('active', 'warehouses.active')
                ->orOn('is_fallback', 'warehouses.is_fallback')
                ->xorOn('is_closed', 'warehouses.is_closed')
                ->andOnNot('deleted_at', 'warehouses.deleted_at')
                ->orOnNot('archived', 'warehouses.archived')
            ->build();

        // a AND b OR c XOR d AND NOT e OR NOT f
        //   = (a AND b) OR (c XOR (d AND NOT e)) OR NOT f
        self::assertSame(
            'SELECT s.id FROM stock_items AS s INNER JOIN warehouses AS w ON '
    . '(((s.warehouse_id = w.id AND s.active = w.active) '
    . 'OR (s.is_fallback = w.is_fallback XOR (s.is_closed = w.is_closed AND NOT (s.deleted_at = w.deleted_at)))) '
    . 'OR NOT (s.archived = w.archived))',
            $this->normalize($sql),
        );
    }

    public function test_where_and_binds_tighter_than_or(): void
    {
        $sql = $this->model->getQueryBuilder()
            ->select('id')
            ->from('stock_items')
            ->where('product_id', '=', 1)
            ->andWhere('quantity', '>', 5)
            ->orWhere('warehouse_id', '=', 6)
            ->build();

        // a AND b OR c = (a AND b) OR c
        self::assertSame(
            'SELECT s.id FROM stock_items AS s WHERE (s.product_id = :p AND s.quantity > :p) OR s.warehouse_id = :p',
            $this->normalize($sql),
        );
    }

    public function test_where_or_then_and(): void
    {
        $sql = $this->model->getQueryBuilder()
            ->select('id')
            ->from('stock_items')
            ->where('product_id', '=', 1)
            ->orWhere('quantity', '>', 5)
            ->andWhere('warehouse_id', '=', 6)
            ->build();

        // a OR b AND c = a OR (b AND c)
        self::assertSame(
            'SELECT s.id FROM stock_items AS s WHERE s.product_id = :p OR (s.quantity > :p AND s.warehouse_id = :p)',
            $this->normalize($sql),
        );
    }

    public function test_negated_pure_closure_is_negated_once(): void
    {
        $sql = $this->model->getQueryBuilder()
            ->select('id')
            ->from('stock_items')
            ->whereNot(fn ($q) => $q
                ->where('product_id', '=', 1)
                ->orWhere('quantity', '>', 5))
            ->build();

        self::assertSame(
            'SELECT s.id FROM stock_items AS s WHERE NOT (s.product_id = :p OR s.quantity > :p)',
            $this->normalize($sql),
        );
    }

    public function test_having_closure_uses_having_conditions(): void
    {
        $sql = $this->model->getQueryBuilder()
            ->select(['stock_items.product_id', 'SUM(stock_items.quantity) AS total'])
            ->from('stock_items')
            ->groupBy('stock_items.product_id')
            ->having(fn ($q) => $q
                ->having('SUM(stock_items.quantity)', '>', 10)
                ->orHaving('SUM(stock_items.quantity)', '<', 0))
            ->build();

        self::assertSame(
            'SELECT s.product_id, SUM(s.quantity) AS total FROM stock_items AS s GROUP BY s.product_id HAVING (SUM(s.quantity) > :p OR SUM(s.quantity) < :p)',
            $this->normalize($sql),
        );
    }

    private function normalize(string $sql): string
    {
        $sql = (string) preg_replace('/\s+/', ' ', trim($sql));

        return (string) preg_replace('/:p_\w+/', ':p', $sql);
    }
}
