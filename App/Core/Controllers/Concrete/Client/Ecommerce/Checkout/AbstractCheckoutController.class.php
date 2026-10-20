<?php

declare(strict_types=1);

use Stripe\StripeClient;

abstract class AbstractCheckoutController extends Controller
{
    public function __construct(
        protected readonly CheckoutFlowService $service,
        protected readonly UserCartItemService $userCart,
    ) {
        return parent::__construct();
    }

    protected function getPaymentIntent(string $method)
    {
        $stripe = new StripeClient(
            $_ENV['STRIPE_SECRET_KEY'],
        );

        return $stripe->paymentIntents->create(
            [
                'amount' => $this->userCart->getTotalPrice()->getMinorAmount()->toInt(),
                'currency' => $this->userCart->getCurrencyCode(),
                'payment_method_types' => $method,
            ],
        );
    }

    protected function guardAjaxStep(string $operation): ?Response
    {
        if (!$this->request->isAjax()) {
            return $this->respondError(
                isAjax: false,
                message: 'Invalid request type',
                redirect: $this->getRedirectUrl(),
                messageType: MessageType::ERROR,
            );
        }

        $step = $this->request->get('step');
        if (empty($step) || !is_string($step)) {
            return $this->respondError(
                isAjax: true,
                message: 'Invalid step parameter',
                redirect: $this->getRedirectUrl(),
                extraData: [
                    'error_code' => 'INVALID_STEP',
                    'operation' => $operation,
                ],
            );
        }

        return null;
    }

    protected function postedStep(): string
    {
        return (string) $this->request->get('step');
    }

    /**
     * Accepts array or JSON-string step payloads, mirroring how the
     * client serializes form data.
     */
    protected function extractStepData(mixed $stepData): ?array
    {
        if ($stepData === null) {
            return [];
        }

        if (is_array($stepData)) {
            return $stepData;
        }

        if (is_string($stepData)) {
            $decoded = json_decode($stepData, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return null;
    }
}
