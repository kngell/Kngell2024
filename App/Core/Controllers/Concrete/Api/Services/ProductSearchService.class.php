<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

final class ProductSearchService implements SearchableInterface
{
    private const CACHE_FOLDER = 'product_search';

    private ProductSearchCache $cache;

    public function __construct(
        private ProductModel $productModel,
        private DedicatedCacheFactory $cacheFactory,
        private IconBuilder $iconBuilder,
        private LoggerInterface $logger,
    ) {
        $this->cache = $this->cacheFactory->createSearchCache(self::CACHE_FOLDER);
    }

    public function search(int $page, int $limit, string $search): array
    {
        $columns = ['pdt_id', 'name', 'sku', 'short_description', 'main_image'];
        $cacheKey = $this->cache->generateSearchKey($page, $limit, $search, $columns);

        $cached = $this->cache->getSearchResult($cacheKey);
        if ($cached !== null) {
            $this->logger->debug('Product search cache hit', [
                'key' => $cacheKey,
                'search' => $search,
                'page' => $page,
            ]);
            return $cached;
        }

        $this->logger->debug('Product search cache miss', [
            'key' => $cacheKey,
            'search' => $search,
            'page' => $page,
        ]);

        try {
            $total = $this->getTotalCount($search);
            $products = $this->productModel->getProductsWithColumns($columns, $page, $limit, $search);

            $items = array_map(
                fn ($product) => $this->formatProduct($product),
                $products,
            );

            $result = [
                'items' => $items,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'hasMore' => ($page * $limit) < $total,
            ];

            $cacheType = $this->cache->getCacheType($search, $items);
            $this->cache->setSearchResult($cacheKey, $result, $cacheType);

            return $result;
        } catch (Throwable $e) {
            $this->logger->error('Product search failed', [
                'error' => $e->getMessage(),
                'page' => $page,
                'search' => $search,
            ]);

            return [
                'items' => [],
                'total' => 0,
                'page' => $page,
                'limit' => $limit,
                'hasMore' => false,
                'error' => 'Failed to search products',
            ];
        }
    }

    private function formatProduct(array $product): array
    {
        $name = $product['name'] ?? '';
        $image = $product['main_image'] ?? '';
        if ($image === '') {
            $image = $this->iconBuilder
                ->createIcon('icon-image', $name ?: 'Product', ['img'])
                ->generate();
        }

        return [
            'value' => (int) ($product['pdt_id'] ?? 0),
            'label' => $name,
            'id' => (int) ($product['pdt_id'] ?? 0),
            'name' => $name,
            'sku' => $product['sku'] ?? '',
            'description' => $product['short_description'] ?? '',
            'image' => $image,
        ];
    }

    private function getTotalCount(string $search): int
    {
        $countKey = $this->cache->generateCountKey($search);

        $cached = $this->cache->getSearchResult($countKey);
        if ($cached !== null) {
            return (int) $cached;
        }

        $total = $this->productModel->countProducts($search);
        $this->cache->setSearchResult($countKey, $total, 'count');

        return $total;
    }
}