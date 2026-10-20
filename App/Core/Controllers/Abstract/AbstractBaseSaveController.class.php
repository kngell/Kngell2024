<?php

declare(strict_types=1);

abstract class AbstractBaseSaveController extends Controller
{
    public function __construct(
        protected ?SaveServiceInterface $saveService,
        protected SaveWorkflowService $saveWorkflow,
        FormCreatorService $frm,
    ) {
        $this->layout(NavbarType::ADMIN);
        $this->frm = $frm;
    }

    public function index(?string $type = null, array $data = []): Response
    {
        if ($this->saveService === null) {
            throw new RuntimeException('SaveService not resolved — ensure entity config provides save_service.');
        }

        $result = $this->saveWorkflow->handle(
            request: $this->request,
            saveService: $this->saveService,
            data: $data,
        );

        return $this->respondFromWorkflowResult($result);
    }

    abstract protected function getEntitySpecificPageTitle(): string;

    private function respondFromWorkflowResult(SaveResult $result): Response
    {
        $isAjax = $this->request->isAjax();

        if ($isAjax && ob_get_level()) {
            ob_clean();
        }

        return match ($result->status) {
            OperationStatus::SUCCESS => $this->respondToSuccessfulSave($result, $isAjax),

            OperationStatus::VALIDATION_ERROR => $this->respondError(
                isAjax:       $isAjax,
                message:      $result->message,
                redirect:     $result->redirectUrl,
                messageType:  MessageType::ERROR,
                statusCode:   $result->statusCode,
                extraData:    ['errors' => $result->errors],
                operation:    $result->operationType,
            ),

            OperationStatus::FILE_STORAGE_ERROR,
            OperationStatus::DATABASE_ERROR => $this->respondError(
                isAjax:      $isAjax,
                message:     $this->buildDatabaseErrorMessage($result),
                redirect:    $result->redirectUrl,
                statusCode:  $result->statusCode,
                extraData:   $result->extraData,
                operation:   $result->operationType,
            ),

            OperationStatus::NO_DATA => $this->respondError(
                isAjax:    $isAjax,
                message:   $result->message,
                redirect:  $result->redirectUrl,
                operation: $result->operationType,
            ),

            default => $this->respondError(
                isAjax:      $isAjax,
                message:     'Unexpected save result.',
                redirect:    $this->navigationHistory->getRedirectUrl() ?? '/',
                statusCode:  HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR,
                operation:   $result->operationType,
            ),
        };
    }

    private function respondToSuccessfulSave(
        SaveResult $result,
        bool $isAjax,
    ): Response {
        $messageType = $result->anythingChanged
            ? MessageType::SUCCESS
            : MessageType::INFO;

        $redirectUrl = $result->redirectUrl
            ?: $this->navigationHistory->getRedirectUrl();

        return $this->respondSuccess(
            isAjax:          $isAjax,
            message:         $result->message,
            redirect:        $redirectUrl,
            messageType:     $messageType,
            extraData:       $result->extraData,
            feedbackOptions: FeedbackOptions::persistent(10000),
            operation:       $result->operationType,
        );
    }

    private function buildDatabaseErrorMessage(SaveResult $result): string
    {
        $message = $result->message;

        // In development, surface the actual listener/DB exception so /admin/category-page/add shows why rollback happened
        $debug = $result->extraData['debug_message'] ?? $result->exception?->getMessage();
        if ($debug && (($_ENV['APP_ENV'] ?? '') === 'development')) {
            $message .= ' ' . $debug;
        }

        return $message;
    }
}