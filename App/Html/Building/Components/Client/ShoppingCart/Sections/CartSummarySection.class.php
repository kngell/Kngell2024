<?php

declare(strict_types=1);

class CartSummarySection extends AbstractBaseHtmlSection
{
    public function __construct(
        HtmlBuilder $htmlBuilder,
        IconBuilder $iconBuilder,
        private readonly ButtonBuilder $buttonBuilder,
        private readonly CartCalculationService $calculationService,
        private readonly CartSummaryCache $cache,
        private readonly MoneyFormatter $moneyFormatter,
        private readonly CheckoutStateManager $stateManager,
        private SessionInterface $session,
    ) {
        parent::__construct($htmlBuilder, $iconBuilder);
    }

    #[Override]
    public function getConfig(array $cartItems = []): array|AbstractHtmlComponent
    {
        if (empty($cartItems)) {
            return [];
        }
        $cartSummary = new CartSummaryComponent(
            htmlBuilder: $this->htmlBuilder,
            buttonBuilder: $this->buttonBuilder,
            iconBuilder: $this->iconBuilder,
            calculationService:    $this->calculationService,
            moneyFormatter: $this->moneyFormatter,
            stateManager: $this->stateManager,
            cacheManager: $this->cache,
            session: $this->session,
        );

        return $cartSummary->build($cartItems);
    }

    #[Override]
    public function getKey(): string
    {
        return ShoppingCartKeys::SUMMARY->value;
    }
}