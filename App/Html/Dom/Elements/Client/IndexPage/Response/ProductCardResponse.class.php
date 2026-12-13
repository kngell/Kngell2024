<?php

declare(strict_types=1);

class ProductCardResponse extends AbstractBaseEntityResponse
{
    use EntityDisplayTrait;
    use ProductPriceTrait;

    private const string DEFAULT_BUTTON_TEXT = 'View Details';
    private const string DEFAULT_BUTTON_LINK = '#';

    public function getEntity(): ?ProductCollection
    {
        return parent::getEntity();
    }

    #[Override]
    public function getPresentationData(
        ?HtmlSectionPresentationService $presentation = null,
    ): array {
        return array_merge(
            $this->getPriceData(),
            [
                'id' => $this->getId(),
                'publicId' => $this->getPublicId(),
                'name' => $this->getName(),
                'slug' => $this->getSlug(),
                'sku' => $this->getSku(),
                'url' => $this->getUrl(),
                'originalPrice' => $this->getOriginalPrice(),
                'rating' => $this->getRating(),
                'reviewCount' => $this->getReviewCount(),
                'buttonText' => $this->getButtonText(),
                'buttonLink' => $this->getButtonLink(),
                'inStock' => $this->isInStock(),
                'stockStatus' => $this->getStockStatus(),
                'stockQuantity' => $this->getStockQuantity(),
                'shortDescription' => $this->getShortDescription(),
                'description' => $this->getDescription(),
                'isFeatured' => $this->isFeatured(),
                'isNew' => $this->isNew(),
                'weight' => $this->getWeight(),
                'dimensions' => $this->getDimensions(),
                'image' => $this->getImage(),
                'imageAlt' => $this->getImageAlt(),
            ],
        );
    }

    // ─── Product Data ────────────────────────────────────────────

    public function getId(): null|int|string
    {
        $entity = $this->getEntity();
        return $entity !== null ? $this->show($entity, 'id') : null;
    }

    public function getPublicId(): ?string
    {
        return $this->getEntity()?->getPublicId()->toString();
    }

    public function getName(): ?string
    {
        $entity = $this->getEntity();
        return $entity !== null ? $this->show($entity, 'name') : null;
    }

    public function getSlug(): ?string
    {
        $entity = $this->getEntity();
        return $entity !== null ? $this->show($entity, 'slug') : null;
    }

    public function getSku(): ?string
    {
        $entity = $this->getEntity();
        return $entity !== null ? $this->show($entity, 'sku') : null;
    }

    public function getOriginalPrice(): ?string
    {
        $regionalPrice = $this->getRegionalPrice();
        if (!$regionalPrice) {
            return null;
        }

        $comparePrice = $regionalPrice->getComparePrice();
        if ($comparePrice) {
            return $this->show($regionalPrice, 'compare_price');
        }

        return $this->show($regionalPrice, 'base_price');
    }

    // ─── Product Details ──────────────────────────────────────────

    public function getRating(): float
    {
        $entity = $this->getEntity();
        if ($entity === null) {
            return 0.0;
        }
        return (float) ($this->show($entity, 'average_rating') ?: 0.0);
    }

    public function getReviewCount(): int
    {
        $entity = $this->getEntity();
        if ($entity === null) {
            return 0;
        }
        return (int) ($this->show($entity, 'review_count') ?: 0);
    }

    public function getUrl(): string
    {
        $product = $this->getEntity();
        if ($product === null) {
            return self::DEFAULT_BUTTON_LINK;
        }

        return "/product/{$product->getSlug()}";
    }

    public function getButtonText(): string
    {
        return self::DEFAULT_BUTTON_TEXT;
    }

    public function getButtonLink(): string
    {
        return $this->getUrl();
    }

    public function isInStock(): bool
    {
        $entity = $this->getEntity();
        if ($entity === null) {
            return false;
        }
        return $entity->getStockStatus()->getStockStatusCode() === StockStatusCode::IN_STOCK;
    }

    public function getStockStatus(): string
    {
        $entity = $this->getEntity();
        if ($entity === null) {
            return 'Unknown';
        }
        return $entity->getStockStatus()->getLabel();
    }

    public function getStockQuantity(): int
    {
        $entity = $this->getEntity();
        if ($entity === null) {
            return 0;
        }
        return (int) ($this->show($entity, 'stock_quantity') ?: 0);
    }

    public function getCategories(): array
    {
        $entity = $this->getEntity();
        if ($entity === null) {
            return [];
        }
        $category = $entity->getCategory();
        return $category !== null ? [$category] : [];
    }

    public function getMainCategory(): ?Category
    {
        return $this->getEntity()?->getCategory();
    }

    public function getBrand(): ?Brand
    {
        return $this->getEntity()?->getBrand();
    }

    public function getShortDescription(): ?string
    {
        $entity = $this->getEntity();
        return $entity !== null ? $this->show($entity, 'short_description') : null;
    }

    public function getDescription(): ?string
    {
        $entity = $this->getEntity();
        return $entity !== null ? $this->show($entity, 'description') : null;
    }

    public function isFeatured(): bool
    {
        return $this->getEntity()?->getIsFeatured() ?? false;
    }

    public function allowsBackOrders(): bool
    {
        return $this->getEntity()?->getAllowBackOrders() ?? false;
    }

    public function isVirtual(): bool
    {
        return $this->getEntity()?->getIsVirtual() ?? false;
    }

    public function isDownloadable(): bool
    {
        return $this->getEntity()?->getIsDownloadable() ?? false;
    }

    public function getTotalSales(): int
    {
        return $this->getEntity()?->getTotalSales() ?? 0;
    }

    public function getWeight(): ?string
    {
        $entity = $this->getEntity();
        return $entity !== null ? $this->show($entity, 'product_weight') : null;
    }

    public function getDimensions(): ?string
    {
        $entity = $this->getEntity();
        return $entity !== null ? $this->show($entity, 'product_dimension') : null;
    }

    public function getAttributesSummary(): array
    {
        $product = $this->getEntity();
        if ($product === null) {
            return [];
        }

        $summary = [];

        if ($brand = $product->getBrand()) {
            $summary['brand'] = $brand->getName();
        }

        if ($category = $product->getCategory()) {
            $summary['category'] = $category->getName();
        }

        if ($weight = $product->getProductWeight()) {
            $summary['weight'] = $weight;
        }

        if ($dimensions = $product->getProductDimension()) {
            $summary['dimensions'] = $dimensions;
        }

        return $summary;
    }

    public function getSeoData(): array
    {
        $product = $this->getEntity();
        if ($product === null) {
            return [];
        }

        return [
            'title' => $this->getName(),
            'description' => $this->getShortDescription(),
            'keywords' => $this->generateKeywords($product),
        ];
    }

    public function isNew(): bool
    {
        $product = $this->getEntity();
        if ($product === null) {
            return false;
        }

        $createdAt = $product->getCreatedAt();
        $thirtyDaysAgo = new DateTime('-30 days');

        return $createdAt > $thirtyDaysAgo;
    }

    public function getStatus(): string
    {
        $entity = $this->getEntity();
        if ($entity === null) {
            return 'Unknown';
        }
        return (string) ($this->showRelated($entity, 'product_status', 'name') ?: 'Unknown');
    }

    public function getVideoUrl(): ?string
    {
        return $this->getEntity()?->getMainVideo();
    }

    public function hasVideo(): bool
    {
        return $this->getVideoUrl() !== null;
    }

    // ─── Private Helper ───────────────────────────────────────────

    private function generateKeywords(ProductCollection $product): string
    {
        $keywords = [];

        $keywords[] = $product->getName();
        $keywords[] = $product->getBrand()?->getName();
        $keywords[] = $product->getCategory()?->getName();
        $keywords[] = $product->getSku();

        if ($product->getIsOnSale()) {
            $keywords[] = 'sale';
            $keywords[] = 'discount';
        }

        if ($product->getIsFeatured()) {
            $keywords[] = 'featured';
        }

        if ($this->isNew()) {
            $keywords[] = 'new';
        }

        return implode(', ', array_filter($keywords));
    }
}