<?php

declare(strict_types=1);

/**
 * Runs the model save + event dispatch inside a DB transaction, committing
 * on success and rolling back — with upload cleanup and form-state
 * persistence for re-display — on any failure, whether thrown or reported
 * via listener results.
 */
final class EntityPersistTransactionRunner
{
    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly FormDataHandlerService $formDataHandler,
    ) {
    }

    public function run(
        Request $request,
        SaveServiceInterface $saveService,
        array $formData,
        FileUploadCompositeInterface $uploadService,
        array $webPaths,
    ): SaveResult {
        $filePaths = $saveService->processFilePaths($formData, $uploadService);
        $formData = array_merge($formData, $filePaths);

        $model = $saveService->getModel();
        $em = $model->getEntityManager();

        $em->beginTransaction();

        try {
            $save = $model->save($formData);

            if (!$save->isSuccess()) {
                throw new RuntimeException($saveService->getEntityName() . ' save failed.');
            }

            $entityId = $this->getEntityIdFromSave($saveService, $save, $formData);
            $operationType = $this->getOperationTypeFromSave($save);
            $wasSkipped = $save->wasSkipped();
            $record = $model->getFromIdentityMap($entityId);
            $model->clearIdentityMap($entityId);

            $identifier = !is_null($record)
                ? [$record->getEntityKeyField() => $record->getEntityPrimarykeyValue()]
                : [];

            $eventDTO = EventDataDTO::from(
                eventName: strtolower($saveService->getEntityName()) . '.saved',
                entityId: $entityId,
                entityKey: $saveService->getEntityKey(),
                record: $record,
                identifier: $identifier,
                formData: $formData,
                publicId: $formData['public_id'] ?? null,
                operation: $operationType,
                wasSkipped: $save->wasSkipped(),
                media: $filePaths,
                modelData: $model->getEventData(),
                context: [
                    'is_new' => $operationType === 'insert',
                    'has_variations' => !empty($formData['variations']),
                    'has_price_change' => isset($formData['base_price']),
                    'block_type' => $formData['block_type'] ?? null,
                    'variant' => $saveService->getVariant(),
                ],
            );

            $event = $saveService->buildSaveEvent($eventDTO);

            $this->eventDispatcher->notify($event);

            $listenerException = $this->findListenerException($event);
            if ($listenerException !== null) {
                return $this->handleFailure(
                    $em,
                    $uploadService,
                    $request,
                    $saveService,
                    $formData,
                    $webPaths,
                    $listenerException,
                );
            }

            $this->formDataHandler->clearStoredFormData($request->getRequestedUri());

            $mainTableChanged = $save->hasChanged();
            $anythingChanged = $mainTableChanged || $event->hasDatabaseChanges();

            $redirectUrl = $saveService->getRedirectUrl(entityId: $entityId, operationType: $operationType->value);
            $message = $saveService->getSuccessMessage(operationType: $operationType->value, wasSkipped: !$anythingChanged);

            $formData = $this->buildResponseFormData($em, $entityId, $formData);

            $em->commit();

            return SaveResult::success(
                entityName: $saveService->getEntityName(),
                entityId: $entityId,
                operationType: $operationType->value,
                anythingChanged: $anythingChanged,
                wasSkipped: $wasSkipped,
                message: $message,
                redirectUrl: $redirectUrl,
                extraData: [
                    $saveService->getEntityName() . '_id' => $entityId,
                    'operation' => $operationType,
                    'was_skipped' => $wasSkipped,
                    'anything_changed' => $anythingChanged,
                    'form_data' => $formData,
                ],
            );
        } catch (Throwable $e) {
            return $this->handleFailure($em, $uploadService, $request, $saveService, $formData, $webPaths, $e);
        }
    }

    private function buildResponseFormData(EntityManagerInterface $em, int $entityId, array $formData): array
    {
        $entity = $em->getEntity();

        if ($entity instanceof Entity) {
            $keyField = $entity->getEntityKeyField();
            if (!$entity->isInitialized($keyField)) {
                $entity->__set($keyField, $entityId);
            }
        }

        $preservedKeys = ['column_id'];
        $preservedValues = array_intersect_key($formData, array_flip($preservedKeys));

        if ($entity instanceof CollectionInterface) {
            return $entity->map(static fn (Entity $item): array => $item->toFormArray())->all();
        }

        if ($entity instanceof Entity) {
            return array_merge($entity->toFormArray(), $preservedValues);
        }

        return $formData;
    }

    private function handleFailure(
        EntityManagerInterface $em,
        FileUploadCompositeInterface $uploadService,
        Request $request,
        SaveServiceInterface $saveService,
        array $formData,
        array $webPaths,
        Throwable $exception,
    ): SaveResult {
        $this->safeRollback($em);
        $this->safeCleanupPermanentFiles($uploadService);
        $this->logDatabaseError($exception);
        $this->safeStoreFormData(
            $formData,
            $uploadService,
            ['system' => [$exception->getMessage()]],
            $webPaths,
            $request->getRequestedUri(),
        );

        $extraData = [];
        if (($_ENV['APP_ENV'] ?? '') === 'development') {
            $extraData['debug_message'] = $exception->getMessage();
        }

        return SaveResult::databaseError(
            entityName: $saveService->getEntityName(),
            redirectUrl: $saveService->getErrorRedirectUrl($formData),
            exception: $exception,
            extraData: $extraData,
        );
    }

    private function findListenerException(EventInterface $event): ?Throwable
    {
        foreach ($event->getResults() as $result) {
            if ($result instanceof Throwable) {
                return $result;
            }
        }

        return null;
    }

    private function safeRollback(EntityManagerInterface $em): void
    {
        try {
            $em->rollback();
        } catch (Throwable $rbEx) {
            error_log('Rollback failed: ' . $rbEx->getMessage());
        }
    }

    private function safeCleanupPermanentFiles(FileUploadCompositeInterface $uploadService): void
    {
        try {
            $uploadService->cleanupPermanentFiles();
        } catch (Throwable $cuEx) {
            error_log('cleanupPermanentFiles failed: ' . $cuEx->getMessage());
        }
    }

    private function safeStoreFormData(
        array $formData,
        FileUploadCompositeInterface $uploadService,
        array $errors,
        array $webPaths,
        string $uri,
    ): void {
        try {
            $this->formDataHandler->storeFormData($formData, $uploadService, $errors, $webPaths, $uri);
        } catch (Throwable $storeEx) {
            error_log('storeFormData failed: ' . $storeEx->getMessage());
        }
    }

    private function getEntityIdFromSave(
        SaveServiceInterface $saveService,
        QueryResult $queryResult,
        array $formData,
    ): int {
        $id = $queryResult->getLastInsertId() ?: $queryResult->getLastUpdateId();

        if (!$id) {
            $entityId = $saveService->getEntityIdFromForm($formData);
            if ($entityId) {
                return $entityId;
            }
        }

        if (!$id) {
            throw new RuntimeException('Could not determine ' . $saveService->getEntityName() . ' ID for persistence.');
        }

        return (int) $id;
    }

    private function getOperationTypeFromSave(QueryResult $queryResult): FeedbackOperation
    {
        return $queryResult->getSqlOperation()?->toFeedbackOperation() ?? 'skip';
    }

    private function logDatabaseError(Throwable $e): void
    {
        error_log('=== DATABASE ERROR ===');
        error_log('Message: ' . $e->getMessage());
        error_log('Code: ' . $e->getCode());
        error_log('File: ' . $e->getFile() . ':' . $e->getLine());
        error_log('Trace: ' . $e->getTraceAsString());

        if (str_contains($e->getMessage(), 'Cannot Convert')) {
            error_log('!!! CHARSET ENCODING ERROR !!!');
        }
    }
}