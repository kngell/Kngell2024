<?php

declare(strict_types=1);

final class CheckoutProcessingController extends AbstractCheckoutController
{
    public function __construct(
        CheckoutFlowService $service,
        UserCartItemService $userCart,
    ) {
        parent::__construct($service, $userCart);
    }

    public function saveStep(): Response
    {
        try {
            $guard = $this->guardAjaxStep('update');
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
                    extraData: ['error_code' => 'INVALID_DATA'],
                );
            }

            $result = $this->service->saveStep($step, $stepData);

            // ✅ Handle validation errors - return field-specific errors
            if ($result->status === OperationStatus::VALIDATION_ERROR) {
                return $this->respondError(
                    isAjax: true,
                    message: $result->message,
                    redirect: $this->getRedirectUrl(),
                    messageType: MessageType::ERROR,
                    statusCode: $result->statusCode,
                    extraData: [
                        'errors' => $result->errors,
                        'operation' => 'update',
                    ],
                );
            }

            if (!$result->isSuccess()) {
                return $this->respondError(
                    isAjax: true,
                    message: $result->message,
                    redirect: $this->getRedirectUrl(),
                    messageType: MessageType::ERROR,
                    extraData: array_merge(
                        $result->data,
                        ['operation' => 'update'],
                    ),
                );
            }

            if ($step === 'step4') {
                $paymentIntent = $this->getPaymentIntent($stepData['payment_method']);
            }
            return $this->respondSuccess(
                isAjax: true,
                message: $result->message,
                redirect: $this->getRedirectUrl(),
                messageType: MessageType::SUCCESS,
                extraData: [
                    'data' => $result->data,
                    'progress' => $result->progress,
                    'operation' => 'update',
                    'cartSummaryHtml' => $result->cartSummaryHtml,
                    'shippingMethods' => $result->shippingMethods,
                    'verdict' => $result->verdict,
                ],
            );
        } catch (Exception $e) {
            $this->logger->error('Error in saveStep', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->respondError(
                isAjax: true,
                message: 'An error occurred while saving your data',
                redirect: $this->getRedirectUrl(),
                messageType: MessageType::ERROR,
                extraData: [
                    'error' => $e->getMessage(),
                    'operation' => 'update',
                ],
            );
        }
    }

    public function placeOrder(): Response
    {
        try {
            if (!$this->request->isAjax()) {
                return $this->respondError(
                    isAjax: false,
                    message: 'Invalid request type',
                    redirect: $this->getRedirectUrl(),
                    messageType: MessageType::ERROR,
                );
            }

            $result = $this->service->placeOrder($this->request->all());

            // ✅ Handle validation errors
            if ($result->status === OperationStatus::VALIDATION_ERROR) {
                return $this->respondError(
                    isAjax: true,
                    message: $result->message,
                    redirect: $this->getRedirectUrl(),
                    messageType: MessageType::ERROR,
                    statusCode: $result->statusCode,
                    extraData: [
                        'errors' => $result->errors,
                        'operation' => 'insert',
                    ],
                );
            }

            if (!$result->isSuccess()) {
                return $this->respondError(
                    isAjax: true,
                    message: $result->message,
                    redirect: $this->getRedirectUrl(),
                    messageType: MessageType::ERROR,
                    extraData: array_merge(
                        $result->data,
                        ['operation' => 'insert'],
                    ),
                );
            }

            return $this->respondSuccess(
                isAjax: true,
                message: $result->message,
                redirect: $result->redirectUrl,
                messageType: MessageType::SUCCESS,
                extraData: array_merge(
                    $result->data,
                    ['operation' => 'insert'],
                ),
            );
        } catch (Exception $e) {
            $this->logger->error('Error in placeOrder', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->respondError(
                isAjax: true,
                message: 'An error occurred while placing your order',
                redirect: $this->getRedirectUrl(),
                messageType: MessageType::ERROR,
                extraData: [
                    'error' => $e->getMessage(),
                    'operation' => 'insert',
                ],
            );
        }
    }
}
