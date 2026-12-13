<?php

declare(strict_types=1);

/**
 * @extends AbstractSingleEntityService<ProductCollection>
 */
final class ProductPriceService extends AbstractSingleEntityService
{
    use ProductConditionsTrait;

    private static array $requestCache = [];
    private static array $priceCache = [];

    public function __construct(
        private readonly ProductCollectionModel $model,
        private readonly RegionContextInterface $regionContext,
        EntityCacheFactory $cacheFactory,
        private readonly ResponsiveImageBuilder $images,
    ) {
        parent::__construct($cacheFactory->create(EntityKey::PRODUCT_COLLECTION));
    }

    public function getPriceForProduct(int $productId): ProductPriceResponse
    {
        $cacheKey = 'price_' . $productId;
        if (isset(self::$priceCache[$cacheKey])) {
            return self::$priceCache[$cacheKey];
        }

        $response = $this->get('product_price_' . $productId);

        if ($response instanceof ProductPriceResponse) {
            self::$priceCache[$cacheKey] = $response;
            return $response;
        }

        $default = $this->getDefaultResponse();
        self::$priceCache[$cacheKey] = $default;
        return $default;
    }

    /**
     * @param int[] $productIds
     *
     * @return array<int, ProductPriceResponse>
     */
    public function getPricesForProducts(array $productIds): array
    {
        if (empty($productIds)) {
            return [];
        }

        $productIds = array_unique($productIds);
        sort($productIds);

        $batchKey = 'batch_' . md5(implode('|', $productIds));

        if (isset(self::$requestCache[$batchKey])) {
            return self::$requestCache[$batchKey];
        }

        $results = [];
        $missingIds = [];

        foreach ($productIds as $id) {
            $priceKey = 'price_' . $id;
            if (isset(self::$priceCache[$priceKey])) {
                $results[$id] = self::$priceCache[$priceKey];
                continue;
            }

            $response = $this->get('product_price_' . $id);

            if ($response instanceof ProductPriceResponse && !$response->isDefault()) {
                self::$priceCache[$priceKey] = $response;
                $results[$id] = $response;
            } else {
                $missingIds[] = $id;
            }
        }

        if (!empty($missingIds)) {
            $dbStart = microtime(true);
            $products = $this->model->getProductsByIds($missingIds);
            $dbTime = (microtime(true) - $dbStart) * 1000;

            $this->logger?->debug(
                '[ProductPriceService] Batch loaded ' . count($missingIds) . ' products in ' . round($dbTime, 2) . 'ms',
            );

            foreach ($products as $product) {
                $response = $this->createResponse($product);

                $page = 'product_price_' . $product->getId();
                $this->cache->getEntityForPage(
                    $page,
                    static::class,
                    fn ($p) => $product,
                    fn ($id) => $product,
                );

                $priceKey = 'price_' . $product->getId();
                self::$priceCache[$priceKey] = $response;
                $results[$product->getId()] = $response;
            }
        }

        self::$requestCache[$batchKey] = $results;

        return $results;
    }

    public function warmupPrices(array $productIds): int
    {
        $warmed = 0;
        foreach ($productIds as $productId) {
            $warmed += $this->warmupIdentifier('product_price_' . $productId);
        }
        return $warmed;
    }

    #[Override]
    public function getDefaultResponse(): ProductPriceResponse
    {
        return new ProductPriceResponse(
            image: $this->images->default(),
            entity: null,
            isDefault: true,
        );
    }

    #[Override]
    protected function fetchEntityFromDb(string $locator): ?Entity
    {
        if (!str_starts_with($locator, 'product_price_')) {
            return null;
        }

        $productId = (int) substr($locator, strlen('product_price_'));
        $regionCode = $this->regionContext->getRegionCode();
        $conditions = $this->buildSingleProductConditions($productId, $regionCode);

        $result = $this->model->one($conditions);
        return $result->exists() ? $result->asClass(ProductCollection::class) : null;
    }

    #[Override]
    protected function fetchEntityByIdFromDb(string $id): ?Entity
    {
        $regionCode = $this->regionContext->getRegionCode();
        $conditions = $this->buildSingleProductConditions((int) $id, $regionCode);

        $result = $this->model->one($conditions);
        return $result->exists() ? $result->asClass(ProductCollection::class) : null;
    }

    #[Override]
    protected function createResponse(Entity $entity): EntityResponseInterface
    {
        $image = $entity instanceof ProductCollection
            ? $this->images->build(
                imageUrl: $entity->getMainImage(),
                alt: $entity->getName(),
                widths: ImageWidths::PRODUCT,
                shape: ImageShape::WRAPPED,
                withThumbnail: true,
            )
            : $this->images->default();

        return new ProductPriceResponse(
            image: $image,
            entity: $entity instanceof ProductCollection ? $entity : null,
            isDefault: false,
        );
    }

    #[Override]
    protected function warmupIdentifier(string $identifier): int
    {
        $entity = $this->fetchEntityFromDb($identifier);
        if ($entity) {
            $this->cache->getEntityForPage(
                $identifier,
                static::class,
                fn ($p) => $entity,
                fn ($id) => $this->fetchEntityByIdFromDb($id),
            );
            return 1;
        }
        return 0;
    }

    public static function clearRequestCache(): void
    {
        self::$requestCache = [];
        self::$priceCache = [];
    }
}