<?php

declare(strict_types=1);

use Brick\Money\Money;

final class CartSummaryComponent implements StandAloneComponentInterface
{
    public function __construct(
        private readonly HtmlBuilder $htmlBuilder,
        private readonly ButtonBuilder $buttonBuilder,
        private readonly IconBuilder $iconBuilder,
        private readonly CartCalculationService $calculationService,
        private readonly MoneyFormatter $moneyFormatter,
        private readonly CheckoutStateManager $stateManager,
        private readonly CartSummaryCache $cacheManager,
        private readonly SessionInterface $session,
        private bool $showAction = true,
        private bool $isCheckoutProcess = false,
    ) {
    }

    /**
     * @param array<CartItem|CartResponse|array>|null $params
     */
    public function build(mixed $params = null): null|array|AbstractHtmlComponent
    {
        $cartItems = $this->extractCartItems($params);

        if (empty($cartItems)) {
            return null;
        }

        // Get state from session
        $state = $this->stateManager->getState();

        // Get cached summary or calculate fresh
        $summary = $this->getCachedSummary($cartItems, $state);

        return $this->htmlBuilder->div()
            ->class('shopping-cart__summary')
            ->add(
                $this->buildTitle(),
                $this->buildSummaryContent($summary),
            );
    }

    // ─── Public API ──────────────────────────────────────────────

    public function setShowAction(bool $showAction): self
    {
        $this->showAction = $showAction;
        return $this;
    }

    public function setIsCheckoutProcess(bool $isCheckoutProcess): self
    {
        $this->isCheckoutProcess = $isCheckoutProcess;
        return $this;
    }

    public function render(mixed $params = null): ?string
    {
        $component = $this->build($params);
        return $component instanceof AbstractHtmlComponent ? $component->generate() : null;
    }

    // ─── Private Methods ─────────────────────────────────────────

    private function getCachedSummary(array $cartItems, CheckoutState $state): CartSummaryDTO
    {
        $userId = $state->getUserId() ?? $this->session->get('user_id');
        $sessionId = $this->session->getSessionId();

        // Try cache for user or guest
        if ($userId) {
            $cached = $this->cacheManager->getForUser((int) $userId);
            if ($cached instanceof CartSummaryDTO) {
                return $cached;
            }
        } else {
            $cached = $this->cacheManager->getForGuest($sessionId);
            if ($cached instanceof CartSummaryDTO) {
                return $cached;
            }
        }

        // Calculate fresh
        $summary = $this->calculationService->calculateTotals($cartItems, $state);

        // Cache the result
        if ($userId) {
            $this->cacheManager->setForUser((int) $userId, $summary);
        } else {
            $this->cacheManager->setForGuest($sessionId, $summary);
        }

        return $summary;
    }

    private function extractCartItems(mixed $cartData): array
    {
        if ($cartData instanceof CartData) {
            return $cartData->items ?? [];
        }

        if ($cartData instanceof CartResponse) {
            return [$cartData];
        }

        if (is_array($cartData)) {
            return $cartData;
        }

        return [];
    }

    private function buildTitle(): AbstractHtmlComponent
    {
        return $this->htmlBuilder
            ->tag('h4')
            ->class('title')
            ->content('Order Summary');
    }

    private function buildSummaryContent(CartSummaryDTO $summary): AbstractHtmlComponent
    {
        return $this->htmlBuilder->div()
            ->class('shopping-cart__summary--content')
            ->add(
                $this->buildSubtotalSection($summary),
                $this->buildTotalSection($summary),
                $this->buildActions(),
                $this->buildTrust(),
            );
    }

    private function buildSubtotalSection(CartSummaryDTO $summary): AbstractHtmlComponent
    {
        return $this->htmlBuilder->div()
            ->class('subtotal')
            ->add(
                $this->buildCouponSection(),
                $this->buildPriceDetails($summary),
            );
    }

    private function buildPriceDetails(CartSummaryDTO $summary): AbstractHtmlComponent
    {
        $html = $this->htmlBuilder;

        $subtotalItems = $html->div()->class('subtotal__price--items')->add(
            $html->tag('h6')->class('subtotal__price--items-title')->content('Subtotal'),
            $html->tag('span')->class('subtotal__price--items-value')->content(
                $summary->getFormattedSubtotal($this->moneyFormatter),
            ),
        );

        $taxes = $html->div()->class('subtotal__price--taxes')->add(
            $this->buildTaxRow('Estimated Tax', $summary->tax),
            $this->buildTaxRow('Shipping', $summary->shipping, $summary->isShippingFree()),
        );

        if ($summary->hasDiscount()) {
            $taxes->add(
                $this->buildTaxRow('Discount', $summary->discount, false, true),
            );
        }

        return $html->div()->class('subtotal__price')->add(
            $subtotalItems,
            $taxes,
        );
    }

    private function buildTaxRow(
        string $label,
        Money $amount,
        bool $isFree = false,
        bool $isDiscount = false,
    ): AbstractHtmlComponent {
        $html = $this->htmlBuilder;
        $valueClass = $isDiscount ? 'taxes-text__value discount' : 'taxes-text__value';
        $displayValue = $isFree ? 'Free' : $this->moneyFormatter->format($amount);

        return $html->div()->class('taxes-text')->add(
            $html->tag('p')->class('taxes-text__title')->content($label),
            $html->tag('p')->class($valueClass)->content($displayValue),
        );
    }

    private function buildTotalSection(CartSummaryDTO $summary): AbstractHtmlComponent
    {
        return $this->htmlBuilder->div()
            ->class('total-price')
            ->add(
                $this->htmlBuilder->tag('h6')->class('title')->content('Total'),
                $this->htmlBuilder->tag('h6')->class('value')->content(
                    $summary->getFormattedTotal($this->moneyFormatter),
                ),
            );
    }

    private function buildActions(): ?AbstractHtmlComponent
    {
        if (!$this->showAction) {
            return null;
        }

        if ($this->isCheckoutProcess) {
            return $this->buttonBuilder->addConfig(
                new ButtonConfig(
                    type: 'submit',
                    label: 'Place Order',
                    size: 'lg',
                    style: 'checkout-submit',
                    ariaLabel: 'Place Order',
                ),
            )->build();
        }

        return $this->htmlBuilder->div()->class('btns')->add(
            $this->htmlBuilder->form()
                ->name('proceed-checkout-frm')
                ->action('/orders/create-new-order')
                ->method('post')
                ->style(['display' => 'inline'])
                ->add(
                    $this->buttonBuilder->addConfig(
                        new ButtonConfig(
                            type: 'submit',
                            label: 'Proceed to Checkout',
                            size: 'lg',
                            style: 'dark',
                            buttonClass: ['btn-dark'],
                            ariaLabel: 'Proceed to Checkout',
                        ),
                    )->build(),
                ),
        );
    }

    private function buildTrust(): AbstractHtmlComponent
    {
        $html = $this->htmlBuilder;

        return $html->div()->class('summary-trust')->add(
            $this->buildTrustItem('icon-trust', 'Secure SSL checkout'),
            $this->buildTrustItem('icon-delivery', 'Fast delivery'),
        );
    }

    private function buildTrustItem(string $iconName, string $label): AbstractHtmlComponent
    {
        return $this->htmlBuilder->div()->class('summary-trust__item')->add(
            $this->iconBuilder->createIcon(
                icon: $iconName,
                ariaLabel: $label,
                iconClass: ['trust'],
            ),
            $this->htmlBuilder->span()->content($label),
        );
    }

    private function buildCouponSection(): AbstractHtmlComponent
    {
        $html = $this->htmlBuilder;

        // Tabs configuration
        $tabConfig = TabConfig::create()
            ->setTabLabelContainerClass(['subtotal__coupon-tabs-label'])
            ->setContentContainerClass(['tabs__content'])
            ->addTab(
                TabItem::create('discount-code', 'Discount Code')
                    ->setState('active')
                    ->setContentClass(['subtotal__coupon--code'])
                    ->setSectionGroups(['discount-group'])
                    ->setPriority(1),
            )
            ->addTab(
                TabItem::create('promo-code', 'Promo Code')
                    ->setContentClass(['subtotal__coupon--code'])
                    ->setSectionGroups(['promo-group'])
                    ->setPriority(2),
            );

        $sectionGroupManager = SectionGroupManager::create()
            ->addGroup(
                SectionGroup::create('discount-group')
                    ->setSectionKeys(['discount-field']),
            )
            ->addGroup(
                SectionGroup::create('promo-group')
                    ->setSectionKeys(['promo-field']),
            );

        $inputHelper = StandaloneInputHelper::create($this->htmlBuilder);
        $idGenerator = new FieldIdGenerator();

        $sectionComponents = [
            'discount-field' => $this->buildDiscountCodeInput($inputHelper, $idGenerator),
            'promo-field' => $this->buildPromoCodeInput($inputHelper, $idGenerator),
        ];

        $applyButton = $this->buttonBuilder->add(
            type: 'button',
            label: 'Apply',
            buttonClass: ['subtotal__coupon--apply'],
        )->build();

        $tabComponent = TabComponent::create(
            htmlBuilder: $html,
            tabConfig: $tabConfig,
            sectionGroupManager: $sectionGroupManager,
            config: TabComponentConfig::simpleTabs(),
        )
            ->setSectionComponents($sectionComponents)
            ->setContainerClass(['subtotal__coupon'])
            ->setContentContainerClass(['subtotal__coupon-content'])
            ->setPanelClass(['subtotal__coupon--panel'])
            ->returnAsArray(false)
            ->build();

        if ($tabComponent instanceof AbstractHtmlComponent) {
            $tabComponent->add($applyButton);
        }

        return $tabComponent;
    }

    private function buildDiscountCodeInput(
        StandaloneInputHelper $inputHelper,
        FieldIdGenerator $idGenerator,
    ): ?AbstractHtmlComponent {
        $field = FormFieldConfig::create(
            name: 'discount-code',
            type: 'text',
            label: 'Enter discount code...',
            placeholder: ' ',
            attributes: ['autocomplete' => 'off'],
            id: $idGenerator->getUniqueId(),
        );

        return $inputHelper->build(['field' => $field]);
    }

    private function buildPromoCodeInput(
        StandaloneInputHelper $inputHelper,
        FieldIdGenerator $idGenerator,
    ): AbstractHtmlComponent {
        $field = FormFieldConfig::create(
            name: 'promo-code',
            type: 'text',
            label: 'Enter promo code...',
            placeholder: ' ',
            attributes: ['autocomplete' => 'off'],
            id: $idGenerator->getUniqueId(),
        );

        return $inputHelper->build(['field' => $field]);
    }
}
