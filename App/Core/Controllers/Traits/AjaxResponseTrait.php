<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @property FlashInterface $flash
 * @property FlashRenderer $flashRenderer
 * @property Request $request
 * @property LoggerInterface $logger
 *
 * @method Response redirect(string $url)
 */
trait AjaxResponseTrait
{
    protected function respondSuccess(
        bool $isAjax,
        string $message,
        string $redirect,
        MessageType $messageType = MessageType::SUCCESS,
        HttpStatusCode $statusCode = HttpStatusCode::HTTP_OK,
        array $extraData = [],
        ?FeedbackOptions $feedbackOptions = null,
        ?string $operation = null,
    ): Response {
        if ($isAjax) {
            $feedback = $this->buildFeedbackBlock(
                message:      $message,
                messageType:  $messageType,
                operation:    $operation,
                options:      $feedbackOptions,
            );

            $response = [
                'success' => true,
                'message' => $message,
                'redirect' => $redirect,
                'operation' => $operation ?? 'skip',
                'feedback' => $feedback,
            ];

            $response = array_merge($response, $extraData);
            $jsonResponse = new JsonResponse($response, HttpStatusCode::HTTP_OK);

            if (in_array($statusCode, [
                HttpStatusCode::HTTP_MOVED_PERMANENTLY,
                HttpStatusCode::HTTP_FOUND,
                HttpStatusCode::HTTP_SEE_OTHER,
                HttpStatusCode::HTTP_TEMPORARY_REDIRECT,
                HttpStatusCode::HTTP_RESUME_INCOMPLETE,
            ], true)) {
                $jsonResponse->setHeader('X-Redirect-Action', '1');
            }

            return $jsonResponse;
        }

        $this->flash->add($message, $messageType, $feedbackOptions ?? FeedbackOptions::default());

        if (isset($this->logger)) {
            $this->logger->info('Redirect with Flash', [
                'message' => $message,
                'redirect' => $redirect,
                'flash_type' => $messageType->value,
            ]);
        }

        return $this->redirect($redirect);
    }

    protected function respondError(
        bool $isAjax,
        string $message,
        string $redirect,
        MessageType $messageType = MessageType::ERROR,
        HttpStatusCode $statusCode = HttpStatusCode::HTTP_BAD_REQUEST,
        array $extraData = [],
        ?FeedbackOptions $feedbackOptions = null,
        ?string $operation = null,
    ): Response {
        $startTime = microtime(true);

        if ($isAjax) {
            $feedback = $this->buildFeedbackBlock(
                message:     $message,
                messageType: $messageType,
                operation:   $operation,
                options:     $feedbackOptions,
            );

            $response = [
                'success' => false,
                'error' => $message,
                'redirect' => $redirect,
                'operation' => $operation ?? 'skip',
                'feedback' => $feedback,
            ];

            $response = array_merge($response, $extraData);

            if (isset($this->logger)) {
                $executionTime = microtime(true) - $startTime;
                $this->logger->error('AJAX Error Response', [
                    'message' => $message,
                    'redirect' => $redirect,
                    'execution_time_ms' => round($executionTime * 1000, 2),
                    'flash_type' => $messageType->value,
                    'status_code' => $statusCode->value,
                ]);
            }

            return new JsonResponse($response, $statusCode);
        }

        $this->flash->add($message, $messageType, $feedbackOptions ?? FeedbackOptions::default());

        if (isset($this->logger)) {
            $this->logger->warning('Redirect with Error Flash', [
                'message' => $message,
                'redirect' => $redirect,
                'flash_type' => $messageType->value,
            ]);
        }

        return $this->redirect($redirect);
    }

    /**
     * Build the `feedback` JSON block from a FeedbackOptions instance
     * (or defaults) plus the operation string.
     *
     * Composition fields (kind, strategy, placement) come from FeedbackOptions
     * and default to null when unset. The client reconciler applies its own
     * scenario preset + service defaults when they're null — per the
     * "server wins, client fallback" precedence rule.
     *
     * @return array{
     *     kind: ?string,
     *     strategy: ?string,
     *     placement: ?string,
     *     type: string,
     *     message: string,
     *     title: ?string,
     *     duration: ?int,
     *     dismissible: bool,
     *     showProgress: bool,
     *     extra: array
     * }
     */
    private function buildFeedbackBlock(
        string $message,
        MessageType $messageType,
        ?string $operation,
        ?FeedbackOptions $options,
    ): array {
        $opts = $options ?? FeedbackOptions::default();
        $optsArray = $opts->toArray();

        return [
            'kind' => $optsArray['kind'],
            'strategy' => $optsArray['strategy'],
            'placement' => $optsArray['placement'],
            'type' => $messageType->value,
            'message' => $message,
            'title' => $optsArray['title'],
            'duration' => $optsArray['duration'],
            'dismissible' => $optsArray['dismissible'],
            'showProgress' => $optsArray['showProgress'],
            'extra' => array_merge(
                $optsArray['extra'],
                $operation !== null ? ['operation' => $operation] : [],
            ),
        ];
    }
}