<?php

declare(strict_types=1);

class ShoppingCartPageConfigFactory extends AbstractRegularPageConfigFactory
{
    public function __construct(
        IconBuilder $iconBuilder,
        private readonly FlashRenderer $flashRenderer,
    ) {
        parent::__construct($iconBuilder);
    }

    #[Override]
    public function getEnumClass(): string
    {
        return ShoppingCartKeys::class;
    }

    #[Override]
    public function getAssets(): array
    {
        return [
            'assets' => [
                'js/librairies/librairy',
                'js/frontend/main/main',
                'css/librairies/librairy',
                'css/frontend/main/main',
                'css/frontend/ecommerce/pages/shopping-cart',
            ],
            'sectionClass' => 'shopping-cart',
            'flashMessage' => $this->flashRenderer->render(),
        ];
    }

    #[Override]
    public function getExpectedControllerClass(): ?string
    {
        return ShoppingCartController::class;
    }

    protected function buildSections(): array
    {
        return [
            CartListSection::class,
            CartSummarySection::class,
            CartEmptySection::class,
        ];
    }
}