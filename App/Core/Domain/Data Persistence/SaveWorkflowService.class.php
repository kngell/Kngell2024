<?php

declare(strict_types=1);

final class SaveWorkflowService implements SaveWorkflowServiceInterface
{
    public function __construct(
        private readonly EmptySaveRequestGuard $emptyGuard,
        private readonly SaveValidationCoordinator $validationCoordinator,
        private readonly SaveFileUploadCoordinator $uploadCoordinator,
        private readonly EntityPersistTransactionRunner $persistRunner,
    ) {
    }

    public function handle(
        Request $request,
        SaveServiceInterface $saveService,
        array $data = [],
    ): SaveResult {
        $expandedData = null;
        $context = null;

        try {
            $expandedData = !empty($data)
                ? array_merge($request->getPost()->getAll(), $data)
                : $request->getPost()->getAll();

            if ($this->emptyGuard->isEmpty($request, $expandedData)) {
                return $this->emptyGuard->abort($saveService);
            }

            $context = $this->validationCoordinator->validate($request, $saveService, $expandedData);
            $uploadService = $this->uploadCoordinator->upload($request, $context);

            $errorResult = $this->validationCoordinator->buildErrorResultIfAny(
                $request,
                $saveService,
                $context,
                $uploadService,
            );
            if ($errorResult !== null) {
                return $errorResult;
            }

            $errorResult = $this->uploadCoordinator->makePermanentOrFail(
                $saveService,
                $uploadService,
                $context->formData,
            );
            if ($errorResult !== null) {
                return $errorResult;
            }

            return $this->persistRunner->run(
                $request,
                $saveService,
                $context->formData,
                $uploadService,
                $context->webPaths,
            );
        } catch (Throwable $e) {
            error_log('SaveWorkflowService handle failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            $formData = $context->formData ?? $expandedData ?? [];
            // Ensure formData is array for getErrorRedirectUrl
            if (!is_array($formData)) {
                $formData = [];
            }
            $extraData = [];
            if (($_ENV['APP_ENV'] ?? '') === 'development') {
                $extraData['debug_message'] = $e->getMessage();
            }
            return SaveResult::databaseError(
                entityName: $saveService->getEntityName(),
                redirectUrl: $saveService->getErrorRedirectUrl($formData),
                exception: $e,
                extraData: $extraData,
            );
        }
    }
}