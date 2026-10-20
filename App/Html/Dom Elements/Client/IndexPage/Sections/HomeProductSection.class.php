<?php

declare(strict_types=1);

class HomeProductSection extends AbstractBaseHtmlSection
{
    private string $pageTarget = 'index';

    public function __construct(
        HtmlBuilder $htmlBuilder,
        IconBuilder $iconBuilder,
        private ProductService $service,
        private readonly ButtonBuilder $buttonBuilder,
    ) {
        parent::__construct($htmlBuilder, $iconBuilder);
    }

    public function getConfig(array $formValues = []): array|AbstractHtmlComponent
    {
        $response = $this->service->getForPage($this->pageTarget);
        $html = $this->htmlBuilder;

        $tabConfig = TabConfig::create()
            ->setTabLabelContainerClass(['products-tabs'])
            ->setContentContainerClass(['tab-content-container'])
            ->addTab(
                TabItem::create('tab-new-arrival', 'New Arrival')
                    ->setState('active')
                    ->setTabLabelClass(['products-tabs__item', 'selected'])
                    ->setContentClass(['products-grid', 'new-arraival'])
                    ->setPriority(1)
                    ->setSectionGroups(['new-arrival']),
            )
            ->addTab(
                TabItem::create('tab-bestseller', 'Bestseller')
                    ->setTabLabelClass(['products-tabs__item'])
                    ->setContentClass(['products-grid', 'bestseller'])
                    ->setPriority(2)
                    ->setSectionGroups(['best-seller']),
            )
            ->addTab(
                TabItem::create('tab-featured-product', 'Featured Products')
                    ->setContentClass(['products-grid', 'featured'])
                    ->setPriority(3)
                    ->setTabLabelClass(['products-tabs__item'])
                    // ->setAttributes(['class' => ['products-tabs__item']])
                    ->setSectionGroups(['featured']),
            );

        $productCards = $this->buildProductCards($response);

        $customContent = $html->div()
            ->class('products-grid', 'animate-fade-in-up', 'animate-delay-200')
            ->add(...$productCards);

        return TabComponent::create(
            htmlBuilder: $html,
            tabConfig: $tabConfig,
            sectionGroupManager: $this->sectionGroupManager(),
            config: TabComponentConfig::productTabs(),
        )->setSectionComponents($this->sectionComponents($response))
            ->setTabConfig($tabConfig)
            // ->setCustomContent($customContent)
            ->setContainerClass(['container', 'products'])
            ->setContainerTag('section')
            ->build();
    }

    public function getKey(): string
    {
        return IndexPageSection::PRODUCT->value;
    }

    /**
     * @param array<ProductCardResponse> $products
     *
     * @return AbstractHtmlComponent[]
     */
    private function buildProductCards(array $products): array
    {
        if (empty($products)) {
            return [];
        }

        $cards = [];
        $addToCartConfig = AddToCartConfig::create();
        $productCardComponent = new ProductCardComponent(
            $this->iconBuilder,
            $this->htmlBuilder,
            $this->buttonBuilder,
            $addToCartConfig,
        );

        foreach ($products as $product) {
            if ($product instanceof ProductCardResponse && !$product->isDefault()) {
                $card = $productCardComponent->build($product);
                if ($card !== null) {
                    $cards[] = $card;
                }
            }
        }

        return $cards;
    }

    private function sectionGroupManager(): ?SectionGroupManager
    {
        $sectionGroupManager = SectionGroupManager::create();

        return $sectionGroupManager
          ->addGroup(
              SectionGroup::create('new-arrival')
                  ->setSectionKeys([
                      'arrivals',
                  ]),
          )->addGroup(
              SectionGroup::create('best-seller')
                  ->setSectionKeys([
                      'best',
                  ]),
          )
          ->addGroup(
              SectionGroup::create('feature-product')
                  ->setSectionKeys([
                      'features',
                  ]),
          );
    }

    private function sectionComponents(array $products): array
    {
        return [
            'arrivals' => $this->buildNewArrivalComponents($products),
            'best' => $this->buildBestSellerComponents(),
            'features' => $this->buildFeaturedComponents(),
        ];
    }

    /**
     * @param array<ProductCardResponse> $products
     *
     * @return null|array
     */
    private function buildNewArrivalComponents(array $products): ?array
    {
        return $this->buildProductCards($products);
    }

    private function buildBestSellerComponents(): ?array
    {
        return []; //$this->buildProductCards($this->service->getBestSellers());
    }

    private function buildFeaturedComponents(): ?array
    {
        return []; //$this->buildProductCards($this->service->getFeaturedProducts());
    }
}