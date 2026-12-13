<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @extends AbstractCollectionEntityService<ProductCollection>
 */
class ProductService extends AbstractCollectionEntityService
{
    use ProductConditionsTrait;

    private const array SECTION_LIMITS = [
        'featured' => 8,
        'new_arrivals' => 6,
        'best_sellers' => 10,
        'trending' => 8,
        'homepage' => 12,
        'sidebar' => 5,
    ];

    public function __construct(
        private readonly ProductCollectionModel $model,
        EntityCacheFactory $factory,
        private readonly RegionContextInterface $regionContext,
        private readonly ResponsiveImageBuilder $images,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($factory->create(EntityKey::PRODUCT), $logger);
    }

    public function getOrganizedForPage(?string $page = null): array
    {
        $responses = $this->get($page);
        return $this->organizeProductsBySection($responses);
    }

    /**
     * @return ProductCardResponse[]
     */
    public function getBySection(string $section, array $options = []): array
    {
        $cacheKey = $this->buildSectionCacheKey($section, $options);

        return $this->cache->remember($cacheKey, function () use ($section, $options) {
            $regionCode = $this->regionContext->getRegionCode();
            $conditions = $this->buildSectionConditions($section, $options, $regionCode);
            $products = $this->fetchProducts($conditions);

            if (empty($products)) {
                return $this->getDefaultResponse();
            }

            return $this->buildResponses($products);
        });
    }

    /**
     * @return ProductCardResponse[]
     */
    public function getFeaturedProducts(?int $limit = null): array
    {
        return $this->getBySection('featured', ['limit' => $limit ?? self::SECTION_LIMITS['featured']]);
    }

    /**
     * @return ProductCardResponse[]
     */
    public function getNewArrivals(?int $limit = null): array
    {
        return $this->getBySection('new_arrivals', ['limit' => $limit ?? self::SECTION_LIMITS['new_arrivals']]);
    }

    /**
     * @return ProductCardResponse[]
     */
    public function getBestSellers(?int $limit = null): array
    {
        return $this->getBySection('best_sellers', ['limit' => $limit ?? self::SECTION_LIMITS['best_sellers']]);
    }

    /**
     * @return ProductCardResponse[]
     */
    public function getTrendingProducts(?int $limit = null): array
    {
        return $this->getBySection('trending', ['limit' => $limit ?? self::SECTION_LIMITS['trending']]);
    }

    /**
     * @return ProductCardResponse[]
     */
    public function getDiscountedProducts(?int $limit = null, ?string $pageTarget = null): array
    {
        /** @var ProductCardResponse[] $allProducts */
        $allProducts = $this->get($pageTarget);

        if (empty($allProducts)) {
            return $this->getDefaultResponse();
        }

        $discounted = array_filter($allProducts, fn ($product) => $product->isOnSale());

        usort($discounted, fn ($a, $b) => $b->getDiscountPercent() <=> $a->getDiscountPercent());

        $limit = $limit ?? self::SECTION_LIMITS['featured'];
        $discounted = array_slice($discounted, 0, $limit);

        return !empty($discounted) ? array_values($discounted) : $this->getDefaultResponse();
    }

    /**
     * @return ProductCardResponse[]
     */
    public function getRelatedProducts(ProductShow $product, int $limit = 4): array
    {
        $cacheKey = "related_products_{$product->getId()}_{$limit}";

        return $this->cache->remember($cacheKey, function () use ($product, $limit) {
            $regionCode = $this->regionContext->getRegionCode();
            $conditions = $this->buildRelatedProductsConditions(
                $product->getId(),
                $product->getCategory()->getId(),
                $regionCode,
                $limit,
            );
            $products = $this->fetchProducts($conditions);
            return $this->buildResponses($products);
        });
    }

    #[Override]
    public function getDefaultResponse(): array
    {
        return [
            new ProductCardResponse(
                image: $this->images->default(),
                entity: null,
                isDefault: true,
            ),
        ];
    }

    #[Override]
    protected function fetchEntitiesFromDbForPage(string $locator): array
    {
        $regionCode = $this->regionContext->getRegionCode();
        $conditions = $this->buildBaseProductConditions($regionCode);
        $conditions['ORDER BY'] = 'price_asc';
        $conditions['LIMIT'] = 24;
        return $this->fetchProducts($conditions);
    }

    #[Override]
    protected function fetchEntitiesFromDbByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $regionCode = $this->regionContext->getRegionCode();
        $conditions = $this->buildBulkProductConditions($ids, $regionCode);
        return $this->fetchProducts($conditions);
    }

    #[Override]
    protected function buildResponses(array $entities): array
    {
        return array_map(
            fn (Entity $entity) => $this->createResponse($entity),
            $entities,
        );
    }

    protected function createResponse(Entity $entity): ProductCardResponse
    {
        return new ProductCardResponse(
            image: $this->buildImage($entity),
            entity: $entity instanceof ProductCollection ? $entity : null,
            isDefault: false,
        );
    }

    private function buildImage(Entity $entity): array
    {
        if (!$entity instanceof ProductCollection) {
            return $this->images->default();
        }

        return $this->images->build(
            imageUrl: $entity->getMainImage(),
            alt: $entity->getName(),
            widths: ImageWidths::PRODUCT,
            shape: ImageShape::WRAPPED,
            withThumbnail: true,
        );
    }

    private function fetchProducts(array $conditions): array
    {
        $result = $this->model->all($conditions);
        return $result->isSuccess() ? $result->asClass() : [];
    }

    private function buildSectionCacheKey(string $section, array $options): string
    {
        $keyParts = ['product_section', $section];

        if (isset($options['category_id'])) {
            $keyParts[] = 'cat_' . $options['category_id'];
        }
        if (isset($options['brand_id'])) {
            $keyParts[] = 'brand_' . $options['brand_id'];
        }
        if (isset($options['limit'])) {
            $keyParts[] = 'limit_' . $options['limit'];
        }
        if (isset($options['min_price']) || isset($options['max_price'])) {
            $keyParts[] = 'price_' . ($options['min_price'] ?? '0') . '_' . ($options['max_price'] ?? '999999');
        }

        return implode('_', $keyParts);
    }

    /**
     * @param ProductCardResponse[] $responses
     */
    private function organizeProductsBySection(array $responses): array
    {
        $organized = ['default' => []];

        foreach ($responses as $response) {
            $product = $response->getEntity();
            if ($product instanceof ProductCollection) {
                $organized['default'][] = $response;
            }
        }

        return $organized;
    }
}