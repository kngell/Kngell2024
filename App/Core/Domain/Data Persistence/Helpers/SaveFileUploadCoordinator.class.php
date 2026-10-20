<?php

declare(strict_types=1);

/**
 * Owns creation and lifecycle of the file upload composite for a save
 * request: running the upload, then either making files permanent or
 * cleaning them up and reporting a storage failure.
 */
final class SaveFileUploadCoordinator
{
    public function __construct(
        private readonly FileUploadFactory $uploader,
    ) {
    }

    public function upload(Request $request, SaveValidationContext $context): FileUploadCompositeInterface
    {
        $uploadService = $this->uploader->create(
            $request,
            $context->validationResult->getErrors(),
            $context->webPaths,
        );

        $uploadService->proceed(false, true);

        return $uploadService;
    }

    /**
     * Returns a file-storage-error SaveResult if committing uploads to
     * permanent storage fails; otherwise null, meaning the caller should
     * proceed to persistence.
     */
    public function makePermanentOrFail(
        SaveServiceInterface $saveService,
        FileUploadCompositeInterface $uploadService,
        array $formData,
    ): ?SaveResult {
        if ($uploadService->makePermanent()) {
            return null;
        }

        $uploadService->cleanup();

        return SaveResult::fileStorageError(
            entityName: $saveService->getEntityName(),
            redirectUrl: $saveService->getErrorRedirectUrl($formData),
        );
    }
}