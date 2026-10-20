<?php

declare(strict_types=1);

final class ProductSearchController extends BaseSearchController
{
    public function __construct(
        private ProductSearchService $productSearchService,
    ) {
    }

    protected function resolveSearchService(): SearchableInterface
    {
        return $this->productSearchService;
    }

    protected function getPartialView(): string
    {
        return '/components/small_banner';
    }

    protected function getSearchLabel(): string
    {
        return 'Product search';
    }
}