<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class QueryBuilderTest extends TestCase
{
    private StockItemModel $model;

    protected function setUp(): void
    {
        $this->model = App::getInstance()->get(StockItemModel::class);
    }

    public function testJoinInitialAndChainedConnectors(): void
    {
        $sql = $this->model->getQueryBuilder()
            ->select('id', 'sku')
            ->from('stock_items')
            ->innerJoin('warehouses')
                ->on('warehouse_id', 'warehouses.id')
                ->onNot('is_closed', 'warehouses.is_closed')
                ->xorOnNot('is_fallback', 'warehouses.is_fallback')
            ->build();

        $this->assertStringContainsString(
            'INNER JOIN warehouses AS ',
            $sql,
        );
        $this->assertMatchesRegularExpression(
            '/\bON\b.*\bAND NOT\b.*\bXOR NOT\b/s',
            $sql,
        );
        $this->assertStringNotContainsString('WHERE', $sql);
    }

    public function testJoinInitialNegatedConnector(): void
    {
        $sql = $this->model->getQueryBuilder()
            ->select('id')
            ->from('stock_items')
            ->leftJoin('warehouses')
                ->onNot('warehouse_id', 'warehouses.id')
                ->orOn('active', 'warehouses.active')
            ->build();

        $this->assertMatchesRegularExpression('/\bLEFT JOIN\b.*\bON NOT\b.*\bOR\b/s', $sql);
    }

    public function testJoinAndXorOnVariants(): void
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

        $this->assertMatchesRegularExpression('/\bON\b/s', $sql);
        $this->assertMatchesRegularExpression('/\bAND\b/s', $sql);
        $this->assertMatchesRegularExpression('/\bOR\b/s', $sql);
        $this->assertMatchesRegularExpression('/\bXOR\b/s', $sql);
        $this->assertMatchesRegularExpression('/\bAND NOT\b/s', $sql);
        $this->assertMatchesRegularExpression('/\bOR NOT\b/s', $sql);
    }

    public function testWhereConnectorsAndNotAliases(): void
    {
        $compiled = $this->model->getQueryBuilder()
            ->select('id', 'sku')
            ->from('stock_items')
            ->where('warehouse_id', '=', 1)
            ->andWhere('quantity', '>', 0)
            ->orWhere('lifecycle_status', 'received')
            ->xorWhere('lot_number', 'LOT-1')
            ->whereNot('status', 'draft')
            ->andWhereNot('blocked', 1)
            ->orWhereNot('archived', 1)
            ->xorWhereNot('damaged', 1)
            ->build();

        $sql = $compiled;

        $this->assertStringContainsString('WHERE', $sql);
        $this->assertMatchesRegularExpression('/\bAND\b/s', $sql);
        $this->assertMatchesRegularExpression('/\bOR\b/s', $sql);
        $this->assertMatchesRegularExpression('/\bXOR\b/s', $sql);
        $this->assertMatchesRegularExpression('/\bAND NOT\b/s', $sql);
        $this->assertMatchesRegularExpression('/\bOR\s*\(?\s*NOT\b/s', $sql);
        $this->assertMatchesRegularExpression('/\bXOR NOT\b/s', $sql);
    }

    public function testShortWhereAliases(): void
    {
        $sql = $this->model->getQueryBuilder()
            ->select('id')
            ->from('stock_items')
            ->where('warehouse_id', '=', 1)
            ->and('quantity', '>=', 5)
            ->or('sku', 'STK-001')
            ->xor('blocked', 1)
            ->not('status', 'draft')
            ->andNot('archived', 1)
            ->orNot('damaged', 1)
            ->xorNot('reserved', 1)
            ->build();

        $this->assertStringContainsString('WHERE', $sql);
        $this->assertMatchesRegularExpression('/\bXOR NOT\b/s', $sql);
    }

    public function testHavingConnectorsAndNotVariants(): void
    {
        $sql = $this->model->getQueryBuilder()
            ->select('warehouse_id', 'COUNT(*) AS total')
            ->from('stock_items')
            ->groupBy('warehouse_id')
            ->having('total', '>', 1)
            ->andHaving('warehouse_id', '!=', 99)
            ->orHaving('total', '=', 0)
            ->xorHaving('warehouse_id', '=', 2)
            ->havingNot('total', '<', 0)
            ->andHavingNot('warehouse_id', '=', 3)
            ->orHavingNot('warehouse_id', '=', 4)
            ->xorHavingNot('warehouse_id', '=', 5)
            ->build();

        $this->assertStringContainsString('HAVING', $sql);
        $this->assertMatchesRegularExpression('/\bAND NOT\b/s', $sql);
        $this->assertMatchesRegularExpression('/\bOR\s*\(?\s*NOT\b/s', $sql);
        $this->assertMatchesRegularExpression('/\bXOR NOT\b/s', $sql);
    }

    public function testJoinAndWhereRemainIsolated(): void
    {
        $sql = $this->model->getQueryBuilder()
            ->select('id', 'sku')
            ->from('stock_items')
            ->innerJoin('warehouses')
                ->on('warehouse_id', 'warehouses.id')
                ->xorOnNot('is_fallback', 'warehouses.is_fallback')
            ->where('sku', 'STK-100')
            ->xorNot('archived', 1)
            ->build();

        $parts = explode('WHERE', $sql, 2);
        $this->assertCount(2, $parts);
        $this->assertStringContainsString('XOR NOT', $parts[0]);
        $this->assertStringContainsString('XOR NOT', $parts[1]);
    }
}
