<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ConditionSegmentationTest extends TestCase
{
    private StockItemModel $model;

    protected function setUp(): void
    {
        $this->model = App::getInstance()->get(StockItemModel::class);
    }

    public function testWherePrecedenceAndOrXorGrouping(): void
    {
        $result = $this->model->all(
            [
                'warehouse_id', '=', 1,
                'OR',
                'product_id', '=', 36,
                'AND',
                'lot_number is null',
                'XOR',
                'lifecycle_status', 'received',
            ],
        );

        $sql = $result->getQueryString();
        $this->assertStringContainsString('WHERE', $sql);
        $this->assertMatchesRegularExpression('/\bOR\b/i', $sql);
        $this->assertMatchesRegularExpression('/\bAND\b/i', $sql);
        $this->assertMatchesRegularExpression('/\bXOR\b/i', $sql);
    }

    public function testWhereUnaryNotAndDoubleNot(): void
    {
        $result = $this->model->all(
            [
                'NOT',
                ['id', 'IN', [44, 45, 46, 47]],
                'AND',
                'NOT',
                'NOT',
                ['quantity', '10'],
            ],
        );

        $sql = $result->getQueryString();
        $this->assertStringContainsString('WHERE', $sql);
        $this->assertMatchesRegularExpression('/\bNOT\b/i', $sql);
        $this->assertStringContainsString('AND s.quantity =', $sql);
    }

    // public function testWhereScopesAndNegatedScopes(): void
    // {
    //     $qb = $this->model->query();
    //     $runner = new TestableStockItemModel();

    //     $runner->exposeApplyMixedConditions(
    //         $qb,
    //         [
    //             'NOT',
    //             '(',
    //             ['status', '=', 'draft'],
    //             'OR',
    //             ['status', '=', 'blocked'],
    //             ')',
    //             'AND',
    //             '(',
    //             ['quantity', '>=', 5],
    //             ')',
    //         ],
    //         method: 'where',
    //         clause: 'where',
    //     );

    //     $sql = $qb->toSql();
    //     $this->assertStringContainsString('NOT', $sql);
    //     $this->assertStringContainsString('quantity', $sql);
    // }

    // public function testWhereImplicitAndAndDanglingConnectors(): void
    // {
    //     $qb = $this->model->query();
    //     $runner = new TestableStockItemModel();

    //     $runner->exposeApplyMixedConditions(
    //         $qb,
    //         [
    //             'AND',
    //             ['sku', '=', 'STK-001'],
    //             ['quantity', '>', 10],
    //             'OR',
    //             'OR',
    //         ],
    //         method: 'where',
    //         clause: 'where',
    //     );

    //     $sql = $qb->toSql();
    //     $this->assertStringContainsString('sku', $sql);
    //     $this->assertStringContainsString('quantity', $sql);
    //     $this->assertStringNotContainsString('OR OR', $sql);
    // }

    // public function testHavingClauseWithNotAndPrecedence(): void
    // {
    //     $qb = $this->model->query();
    //     $qb->select(['category_id', 'SUM(quantity) AS total_qty'])
    //         ->from('stock_items')
    //         ->groupBy('category_id');

    //     $runner = new TestableStockItemModel();
    //     $runner->exposeApplyMixedConditions(
    //         $qb,
    //         [
    //             ['total_qty', '>', 100],
    //             'OR',
    //             'NOT',
    //             '(',
    //             ['category_id', 'IN', [9, 10]],
    //             'AND',
    //             ['total_qty', '<', 500],
    //             ')',
    //         ],
    //         method: 'having',
    //         clause: 'having',
    //     );

    //     $sql = $qb->toSql();
    //     $this->assertStringContainsString('HAVING', $sql);
    //     $this->assertStringContainsString('total_qty', $sql);
    // }

    // public function testOnClauseWithNotScopesAndPrecedence(): void
    // {
    //     $qb = $this->model->query();
    //     $qb->select(['stock_items.*'])
    //         ->from('stock_items')
    //         ->leftJoin('warehouses');

    //     $runner = new TestableStockItemModel();
    //     $runner->exposeApplyMixedConditions(
    //         $qb,
    //         [
    //             ['warehouses.id', '=', 'stock_items.warehouse_id'],
    //             'AND',
    //             'NOT',
    //             ['warehouses.is_closed', '=', 1],
    //             'OR',
    //             '(',
    //             ['warehouses.is_fallback', '=', 1],
    //             'AND',
    //             ['warehouses.active', '=', 1],
    //             ')',
    //         ],
    //         method: 'on',
    //         clause: 'on',
    //     );

    //     $sql = $qb->toSql();
    //     $this->assertStringContainsString('LEFT JOIN', $sql);
    //     $this->assertStringContainsString('ON', $sql);
    // }

    // public function testInvalidClauseThrowsException(): void
    // {
    //     $qb = $this->model->query();
    //     $runner = new TestableStockItemModel();

    //     $this->expectException(InvalidArgumentException::class);
    //     $runner->exposeApplyMixedConditions($qb, [['id', '=', 1]], method: 'where', clause: 'invalid_clause');
    // }
}
