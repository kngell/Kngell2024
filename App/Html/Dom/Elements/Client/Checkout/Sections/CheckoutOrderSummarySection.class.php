<?php

declare(strict_types=1);

class CheckoutOrderSummarySection extends AbstractBaseHtmlSection
{
    public function __construct(
        HtmlBuilder $htmlBuilder,
        IconBuilder $iconBuilder,
        private readonly ButtonBuilder $buttonBuilder,
        private readonly CartCalculationService $calculationService,
        private readonly CartSummaryCache $cache,
        private readonly MoneyFormatter $moneyFormatter,
        private SessionInterface $session,
        private readonly CheckoutStateManager $stateManager,
    ) {
        parent::__construct($htmlBuilder, $iconBuilder);
    }

    public function getConfig(array $cartItems = []): array|AbstractHtmlComponent
    {
        $summary = new CartSummaryComponent(
            htmlBuilder: $this->htmlBuilder,
            buttonBuilder: $this->buttonBuilder,
            iconBuilder:$this->iconBuilder,
            calculationService: $this->calculationService,
            moneyFormatter: $this->moneyFormatter,
            stateManager: $this->stateManager,
            cacheManager: $this->cache,
            session: $this->session,
            showAction: false,
            isCheckoutProcess: true,
        );
        return $summary->build($cartItems);
    }

    public function getKey(): string
    {
        return CheckoutSection::SUMMARY->value;
    }
}