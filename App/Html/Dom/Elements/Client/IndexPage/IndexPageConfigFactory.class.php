<?php

declare(strict_types=1);

class IndexPageConfigFactory extends AbstractRegularPageConfigFactory
{
    #[Override]
    public function getEnumClass(): string
    {
        return IndexPageSection::class;
    }

    #[Override]
    public function getAssets(): array
    {
        return [
            'assets' => [
                'css/librairies/librairy',
                'css/frontend/main/main',
                'js/librairies/librairy',
                'js/frontend/main/main',
            ],
            'sectionClass' => 'index-page',
        ];
    }

    #[Override]
    public function getExpectedControllerClass(): ?string
    {
        return EcommerceController::class;
    }

    protected function buildSections(): array
    {
        return [
            BigBannerSection::class,
            DiscountSection::class,
            HeroSection::class,
            HomePageCategoriesSection::class,
            HomeProductSection::class,
            SmallBannerSection::class,
            SummerBannerSection::class,
        ];
    }
}