<?php

declare(strict_types=1);

final class SaveValidationCoordinator
{
    public function __construct(
        private readonly ValidatorInterface $validator,
        private readonly FormDataHandlerService $formDataHandler,
    ) {
    }

    public function validate(
        Request $request,
        SaveServiceInterface $saveService,
        array $expandedData,
    ): SaveValidationContext {
        $formData = $this->formDataHandler->prepareForValidation($expandedData);
        $webPaths = $this->formDataHandler->extractWebPathsFromForm($formData);

        $validationResult = $this->validator->validate(
            array_merge($formData, $request->getFiles()->all()),
            $saveService->getValidationRules(),
            $saveService->getModel(),
        );

        return new SaveValidationContext($formData, $webPaths, $validationResult);
    }

    public function buildErrorResultIfAny(
        Request $request,
        SaveServiceInterface $saveService,
        SaveValidationContext $context,
        FileUploadCompositeInterface $uploadService,
    ): ?SaveResult {
        $hasErrors = !$context->validationResult->isValid() || !empty($uploadService->getErrors());

        if (!$hasErrors) {
            return null;
        }

        $errors = array_merge(
            $context->validationResult->getErrors(),
            $uploadService->getErrors(),
        );

        $this->formDataHandler->storeFormData(
            $context->formData,
            $uploadService,
            $errors,
            $context->webPaths,
            $request->getRequestedUri(),
        );

        return SaveResult::validationError(
            entityName: $saveService->getEntityName(),
            errors: $errors,
            redirectUrl: $saveService->getErrorRedirectUrl($context->formData),
        );
    }
}