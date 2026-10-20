<?php

declare(strict_types=1);

final class EmptySaveRequestGuard
{
    public function __construct(
        private readonly FormDataHandlerService $formDataHandler,
        private readonly NavigationHistoryService $navigationHistory,
    ) {
    }

    public function isEmpty(Request $request, array $data, array $additionalKeysToExclude = []): bool
    {
        return $this->formDataHandler->isEmptyData($data, $additionalKeysToExclude)
            && $request->getFiles()->isEmpty();
    }

    public function abort(SaveServiceInterface $saveService): SaveResult
    {
        $entityName = $saveService->getEntityName();
        $redirectUrl = $this->navigationHistory->getRedirectUrl() ?? '/';

        return SaveResult::noData(
            entityName: $entityName,
            message: "No {$entityName} data to save",
            redirectUrl: $redirectUrl,
        );
    }
}