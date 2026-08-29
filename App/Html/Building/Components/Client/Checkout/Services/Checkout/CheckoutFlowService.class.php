<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

final class CheckoutFlowService
{
    private const array SENSITIVE_STEP4_FIELDS = [
        'card_number', 'cvv', 'cardholder_name', 'expiry', 'expiry_month', 'expiry_year',
    ];

    public function __construct(
        private readonly CheckoutStateManager $stateManager,
        private readonly CheckoutStepProcessor $stepProcessor,
        private readonly CheckoutOrderProcessor $orderProcessor,
        private readonly UserCartItemService $userCartService,
        private readonly CartSummaryComponent $cartSummaryComponent,
        private readonly CheckoutShippingService $shippingService,
        private readonly LoggerInterface $logger,
        // TODO: inject a payment gateway/tokenizer here. Raw card data must
        // be exchanged for a token before createPaymentMethodSelection()
        // returns — it must never be the thing that gets persisted.
        // private readonly PaymentGatewayInterface $paymentGateway,
    ) {
    }

    public function saveStep(string $step, array $data): CheckoutResult
    {
        try {
            $outcome = $this->computeAndStoreVerdict($step, $data, persistStepData: true);
            $state = $outcome['state'];
            $verdict = $outcome['verdict'];

            $cartItems = $this->userCartService->getCartData();

            $cartSummary = $this->cartSummaryComponent
                ->setIsCheckoutProcess(true)
                ->setShowAction(true)
                ->build($cartItems);

            $cartSummaryHtml = $cartSummary instanceof AbstractHtmlComponent
                ? $cartSummary->generate()
                : null;

            $shippingMethods = $this->shippingService->getShippingMethods($state);

            $this->logger->info('Checkout step saved', [
                'step' => $step,
                'verdictStatus' => $verdict['status'],
                'progress' => $state->getProgress(),
            ]);

            return CheckoutResult::success(
                message: 'Step saved successfully',
                data: $state->toArray(),
                progress: (int) $state->getProgress(),
                cartSummaryHtml: $cartSummaryHtml,
                shippingMethods: $shippingMethods,
                verdict: $verdict,
            );
        } catch (Exception $e) {
            $this->logger->error('Error saving checkout step', [
                'step' => $step,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return CheckoutResult::error(
                message: $e->getMessage(),
                errorCode: 'STEP_ERROR',
                data: ['step' => $step],
            );
        }
    }

    public function validateStep(string $step, array $data): CheckoutResult
    {
        try {
            $state = $this->stateManager->getState();
            $cachedStatus = $state->getStepStatus($step);

            // If this step already has a computed verdict, trust it rather
            // than re-deriving from persisted data. This matters especially
            // for step4: sensitive fields (card number/CVV) are redacted
            // from persisted state immediately after save, so re-running
            // full validation against stored data would incorrectly fail
            // a step that was genuinely valid moments ago.
            if ($cachedStatus !== 'untouched') {
                return CheckoutResult::success(
                    message: 'Step checked',
                    data: $state->toArray(),
                    progress: (int) $state->getProgress(),
                    verdict: ['status' => $cachedStatus, 'errors' => $state->getStepErrors($step)],
                );
            }

            $outcome = $this->computeAndStoreVerdict($step, $data, persistStepData: true);

            return CheckoutResult::success(
                message: 'Step checked',
                data: $outcome['state']->toArray(),
                progress: (int) $outcome['state']->getProgress(),
                verdict: $outcome['verdict'],
            );
        } catch (Exception $e) {
            $this->logger->error('Error validating checkout step', [
                'step' => $step,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return CheckoutResult::error(
                message: 'An error occurred while validating this step',
                errorCode: 'STEP_CHECK_ERROR',
                data: ['step' => $step],
            );
        }
    }

    public function cancelStep(string $step): CheckoutResult
    {
        try {
            $this->stepProcessor->assertValidStep($step);

            $state = $this->stateManager->getState();

            $steps = $state->getSteps();
            unset($steps[$step]);
            $state->setSteps($steps);
            $state->clearStepVerdict($step);

            switch ($step) {
                case 'step1':
                    $state->setCheckoutType(null);
                    break;
                case 'step2':
                    $state->setShippingAddress(null)->setBillingAddress(null)->setShippingMethod(null);
                    break;
                case 'step3':
                    $state->setShippingMethod(null);
                    break;
                case 'step4':
                    $state->setPaymentMethod(null);
                    break;
            }

            $state->setUpdatedAt(new DateTimeImmutable());
            $this->stateManager->saveState($state);

            $this->logger->info('Checkout step cancelled', [
                'step' => $step,
                'progress' => $state->getProgress(),
            ]);

            return CheckoutResult::success(
                message: 'Step reset',
                data: $state->toArray(),
                progress: (int) $state->getProgress(),
                verdict: ['status' => 'untouched', 'errors' => []],
            );
        } catch (Exception $e) {
            $this->logger->error('Error cancelling checkout step', [
                'step' => $step,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return CheckoutResult::error(
                message: 'An error occurred while resetting this step',
                errorCode: 'STEP_CANCEL_ERROR',
                data: ['step' => $step],
            );
        }
    }

    public function placeOrder(array $finalData = []): CheckoutResult
    {
        try {
            $state = $this->stateManager->getState();

            if (!$state->isComplete()) {
                return CheckoutResult::error(
                    message: 'Please complete all checkout steps before placing your order',
                    errorCode: 'INCOMPLETE_CHECKOUT',
                );
            }

            $validationResult = $this->stepProcessor->validateAll(['steps' => $state->getSteps()]);

            if (!$validationResult['success']) {
                return CheckoutResult::validationError(
                    errors: $validationResult['errors'],
                    message: 'Please fix the errors below.',
                );
            }

            $cartItems = $this->userCartService->getCartData();

            if (empty($cartItems->items)) {
                return CheckoutResult::error(
                    message: 'Your cart is empty',
                    errorCode: 'EMPTY_CART',
                );
            }

            $cartSummary = $this->cartSummaryComponent
                ->setIsCheckoutProcess(true)
                ->setShowAction(true)
                ->build($cartItems);

            $summaryHtml = $cartSummary instanceof AbstractHtmlComponent
                ? $cartSummary->generate()
                : null;

            $orderResult = $this->orderProcessor->process($state, $summaryHtml, $finalData);

            if (!$orderResult['success']) {
                return CheckoutResult::error(
                    message: $orderResult['error'] ?? 'Failed to place order',
                    errorCode: $orderResult['errorCode'] ?? 'ORDER_ERROR',
                );
            }

            $this->clearCheckout();

            return CheckoutResult::success(
                message: $orderResult['message'] ?? 'Order placed successfully!',
                redirectUrl: $orderResult['redirect'] ?? '/order-confirmation',
                data: [
                    'orderNumber' => $orderResult['orderNumber'] ?? null,
                    'orderId' => $orderResult['orderId'] ?? null,
                ],
            );
        } catch (Exception $e) {
            $this->logger->error('Error placing order', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return CheckoutResult::error(
                message: 'An error occurred while placing your order',
                errorCode: 'ORDER_ERROR',
            );
        }
    }

    public function getReviewData(): array
    {
        $state = $this->stateManager->getState();
        $cartData = $this->userCartService->formatCartData($this->userCartService->getCartData());
        $shippingMethods = $this->shippingService->getShippingMethods($state);
        $selectedMethod = $this->shippingService->getSelectedMethod($shippingMethods, $state);
        $paymentMethod = $state->getPaymentMethod();

        return [
            'checkoutType' => $state->getCheckoutType(),
            'shippingAddress' => $state->getShippingAddress(),
            'billingAddress' => $state->getBillingAddress(),
            'billingSameAsShipping' => $state->getSteps()['step2']['billingSameAsShipping'] ?? false,
            'selectedShippingMethod' => $selectedMethod,
            'shippingMethods' => $shippingMethods,
            // Only the derived, non-sensitive selection is ever exposed here —
            // raw step4 storage is never read for display purposes.
            'paymentMethod' => $paymentMethod?->type,
            'paymentDisplay' => $paymentMethod !== null ? [
                'type' => $paymentMethod->type,
                'cardBrand' => $paymentMethod->cardBrand,
                'last4' => $paymentMethod->last4,
            ] : null,
            'cartItems' => $cartData['items'] ?? [],
            'cartTotal' => $cartData['totalPriceFormatted'] ?? '0.00',
            'isGift' => $state->getSteps()['step3']['isGift'] ?? false,
            'giftMessage' => $state->getSteps()['step3']['giftMessage'] ?? null,
            'isComplete' => $state->isComplete(),
            'progress' => $state->getProgress(),
        ];
    }

    public function clearCheckout(): void
    {
        $this->stateManager->clear();
        $this->logger->info('Checkout data cleared');
    }

    public function getState(): CheckoutState
    {
        return $this->stateManager->getState();
    }

    // ─── Private Helper Methods ─────────────────────────────────

    /**
     * @return array{verdict: array, state: CheckoutState}
     */
    private function computeAndStoreVerdict(string $step, ?array $data, bool $persistStepData): array
    {
        $state = $this->stateManager->getState();

        $sanitizedPayload = $data !== null && $data !== []
            ? $this->stepProcessor->sanitize($step, $data)
            : [];

        $steps = $state->getSteps();

        // Merged against the previously PERSISTED (already-redacted) copy.
        // For step4 this means sensitive fields only exist in this merged
        // array when they were part of THIS request's fresh submission.
        $mergedFullData = array_merge($steps[$step] ?? [], $sanitizedPayload);
        if ($step === 'step4' && ($mergedFullData['payment_method'] ?? null) !== 'card') {
            unset($mergedFullData['payment_details']);
        }
        // Verdict computation runs against the full data — this is the one
        // place in the request where raw card fields are legitimately
        // needed (format/Luhn/expiry checks via the YAML rules).
        $verdict = $this->stepProcessor->computeVerdict($step, $mergedFullData, $state);
        $state->setStepVerdict($step, $verdict['status'], $verdict['errors']);

        if ($persistStepData) {
            // Derive domain fields (payment brand/token, address ids, etc.)
            // BEFORE redaction — this still needs the raw fields.
            $this->updateDerivedFields($state, $step, $mergedFullData, $verdict);

            // Only the redacted subset is ever written to persisted state.
            $steps[$step] = $this->redactForPersistence($step, $mergedFullData);
            $state->setSteps($steps);
        }

        $state->setUpdatedAt(new DateTimeImmutable());
        $this->stateManager->saveState($state);

        return ['verdict' => $verdict, 'state' => $state];
    }

    private function redactForPersistence(string $step, array $stepData): array
    {
        if ($step !== 'step4') {
            return $stepData;
        }

        if (isset($stepData['payment_details']) && is_array($stepData['payment_details'])) {
            foreach (self::SENSITIVE_STEP4_FIELDS as $field) {
                unset($stepData['payment_details'][$field]);
            }
        }

        return $stepData;
    }

    private function updateDerivedFields(CheckoutState $state, string $step, array $processedData, array $verdict): void
    {
        switch ($step) {
            case 'step1':
                $state->setCheckoutType($processedData['checkoutType'] ?? 'guest');
                break;
            case 'step2':
                $state->setShippingAddress($processedData['shippingAddress'] ?? null);
                $state->setBillingAddress($processedData['billingAddress'] ?? null);

                if ($state->getShippingMethod() !== null) {
                    $state->setShippingMethod(null);
                    $this->recomputeStepVerdict($state, 'step3');
                }
                break;
            case 'step3':
                $state->setShippingMethod($processedData['shippingMethod'] ?? null);
                break;
            case 'step4':
                // Don't attempt brand detection/tokenization against data
                // that already failed format/Luhn/expiry validation.
                if ($verdict['status'] !== 'valid') {
                    $state->setPaymentMethod(null);
                    break;
                }

                $paymentSelection = $this->createPaymentMethodSelection($processedData);
                // Explicit null clears any stale prior selection — never
                // silently leave an old card's brand/last4 in place when
                // the current submission didn't produce a valid one.
                $state->setPaymentMethod($paymentSelection);

                if ($paymentSelection === null && ($processedData['payment_method'] ?? null) === 'card') {
                    $errors = $state->getStepErrors($step);
                    $errors['payment_details']['card_number'][] =
                        "We couldn't process this card. Please check the details and try again.";
                    $state->setStepVerdict($step, 'incomplete', $errors);
                }
                break;
        }
    }

    private function createPaymentMethodSelection(array $processedData): ?PaymentMethodSelection
    {
        try {
            $type = $processedData['payment_method'] ?? null;
            if ($type === null) {
                return null;
            }

            $paymentMethod = PaymentMethod::tryFrom($type);
            if ($paymentMethod === null || !$paymentMethod->exists()) {
                $this->logger->warning('Invalid or unsupported payment method', ['type' => $type]);
                return null;
            }

            if ($paymentMethod !== PaymentMethod::CARD) {
                return PaymentMethodSelection::from(type: $paymentMethod);
            }

            $details = $processedData['payment_details'] ?? [];
            $cardNumber = $details['card_number'] ?? null;
            if ($cardNumber === null) {
                return null;
            }

            $cardBrand = $this->detectCardBrand($cardNumber);
            if ($cardBrand === null) {
                $this->logger->warning('Unrecognized card brand for submitted card number');
                return null;
            }

            $last4 = substr($cardNumber, -4);

            // TODO: exchange $details (card_number, cvv, expiry_month,
            // expiry_year, cardholder_name) for a token via the payment
            // gateway HERE. $processedData/$details are in-memory only for
            // this request — they are never persisted (see
            // redactForPersistence) — so this is the only point in the
            // flow where the raw values are legitimately available.
            // $paymentToken = $this->paymentGateway->tokenize($details);
            $paymentToken = $processedData['payment_token'] ?? null; // placeholder until gateway is wired in

            return PaymentMethodSelection::from(
                type: $paymentMethod,
                cardBrand: $cardBrand,
                last4: $last4,
                paymentToken: $paymentToken,
            );
        } catch (DomainException | InvalidArgumentException $e) {
            $this->logger->warning('Failed to create payment selection', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function detectCardBrand(string $cardNumber): ?CardBrand
    {
        $digits = preg_replace('/\D/', '', $cardNumber);

        return match (true) {
            (bool) preg_match('/^4/', $digits) => CardBrand::VISA,
            (bool) preg_match('/^(5[1-5]|2(2[2-9]|[3-6]\d|7[01]|720))/', $digits) => CardBrand::MASTERCARD,
            (bool) preg_match('/^3[47]/', $digits) => CardBrand::AMEX,
            (bool) preg_match('/^6(?:011|5)/', $digits) => CardBrand::DISCOVER,
            default => null,
        };
    }

    private function recomputeStepVerdict(CheckoutState $state, string $step): void
    {
        if ($state->getStepStatus($step) === 'untouched') {
            return;
        }

        try {
            $verdict = $this->stepProcessor->computeVerdict($step, $state->getSteps()[$step] ?? [], $state);
            $state->setStepVerdict($step, $verdict['status'], $verdict['errors']);
        } catch (Exception $e) {
            $this->logger->warning('Failed to recompute dependent step verdict', [
                'step' => $step,
                'error' => $e->getMessage(),
            ]);
            $state->clearStepVerdict($step);
        }
    }
}