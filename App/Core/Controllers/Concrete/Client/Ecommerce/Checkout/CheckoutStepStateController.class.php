<?php

declare(strict_types=1);

final class CheckoutStepStateController extends AbstractCheckoutController
{
    public function __construct(
        CheckoutFlowService $service,
        UserCartItemService $userCart,
    ) {
        parent::__construct($service, $userCart);
    }

    public function validateStep(): Response
    {
        try {
            $guard = $this->guardAjaxStep('check');
            if ($guard !== null) {
                return $guard;
            }

            $step = $this->postedStep();
            $stepData = $this->extractStepData($this->request->get('step_data'));
            if ($stepData === null) {
                return $this->respondError(
                    isAjax: true,
                    message: 'Invalid data format',
                    redirect: $this->getRedirectUrl(),
                    extraData: [
                        'error_code' => 'INVALID_DATA',
                        'operation' => 'check',
                    ],
                );
            }
            $result = $this->service->validateStep($step, $stepData);

            if (!$result->isSuccess()) {
                return $this->respondError(
                    isAjax: true,
                    message: $result->message,
                    redirect: $this->getRedirectUrl(),
                    statusCode: $result->statusCode,
                    extraData: array_merge(
                        $result->data,
                        ['operation' => 'check'],
                    ),
                );
            }

            return $this->respondSuccess(
                isAjax: true,
                message: $result->message,
                redirect: $this->getRedirectUrl(),
                extraData: [
                    'progress' => $result->progress,
                    'verdict' => $result->verdict,
                    'errors' => $result->verdict['status'] === 'valid' ? [] : $result->verdict['errors'],
                    'operation' => 'check',
                ],
            );
        } catch (Exception $e) {
            $this->logger->error('Error in validateStep', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->respondError(
                isAjax: true,
                message: 'An error occurred while validating your data',
                redirect: $this->getRedirectUrl(),
                messageType: MessageType::ERROR,
                extraData: [
                    'error' => $e->getMessage(),
                    'operation' => 'check',
                ],
            );
        }
    }

    /**
     * Wizard back-navigation: clears the abandoned step's data and verdict
     * from the session so revisiting starts fresh.
     */
    public function cancelStep(): Response
    {
        try {
            $guard = $this->guardAjaxStep('cancel');
            if ($guard !== null) {
                return $guard;
            }

            $step = $this->postedStep();

            $result = $this->service->cancelStep($step);

            if (!$result->isSuccess()) {
                return $this->respondError(
                    isAjax: true,
                    message: $result->message,
                    redirect: $this->getRedirectUrl(),
                    statusCode: $result->statusCode,
                    extraData: array_merge(
                        $result->data,
                        ['operation' => 'cancel'],
                    ),
                );
            }

            return $this->respondSuccess(
                isAjax: true,
                message: $result->message,
                redirect: $this->getRedirectUrl(),
                extraData: [
                    'progress' => $result->progress,
                    'operation' => 'cancel',
                ],
            );
        } catch (Exception $e) {
            $this->logger->error('Error in cancelStep', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->respondError(
                isAjax: true,
                message: 'An error occurred while resetting this step',
                redirect: $this->getRedirectUrl(),
                messageType: MessageType::ERROR,
                extraData: [
                    'error' => $e->getMessage(),
                    'operation' => 'cancel',
                ],
            );
        }
    }
}
