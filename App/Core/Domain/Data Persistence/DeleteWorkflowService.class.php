<?php

declare(strict_types=1);

final class DeleteWorkflowService
{
    public function __construct(
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    public function handle(
        DeleteServiceInterface $deleteService,
        array $id,
        string $deleteOption = 'archive',
        ?string $blockType = null,
    ): DeleteResult {
        $record = $deleteService->findRecord($id);

        if (!$record) {
            return DeleteResult::failure(
                errorMessage: $deleteService->getLabel() . ' not found.',
                errorDetails: [
                    'id' => $id,
                ],
            );
        }

        if ($deleteService->isRecordDeleted($record) && $deleteOption === 'archive') {
            return DeleteResult::success(
                id: $id,
                name: $deleteService->resolveDisplayName($record),
                affectedRows: 0,
                wasSkipped: true,
                skipReason: $deleteService->getLabel() . ' was already archived',
                isSoftDeleted: true,
                deleteOption: 'archive',
            );
        }

        return $this->executeDelete(
            $deleteService,
            $id,
            $deleteOption,
            $record,
            $blockType,
        );
    }

    private function executeDelete(
        DeleteServiceInterface $deleteService,
        array $id,
        string $deleteOption,
        object $record,
        ?string $blockType = null,
    ): DeleteResult {
        $em = $deleteService->getEntityManager();
        $em->beginTransaction();

        try {
            $deleteService->clearModelState();
            $modelResult = $deleteService->performDelete($record, $deleteOption);

            if (!$modelResult->isSuccess()) {
                $em->rollback();
                $deleteService->clearModelState();

                return DeleteResult::failure(
                    errorMessage: $deleteService->getLabel() . ' deletion failed.',
                    errorDetails: [
                        'id' => $id,
                        'skip_reason' => $modelResult->getSkipReason(),
                        'deleteOption' => $deleteOption,
                    ],
                );
            }

            if ($modelResult->wasSkipped()) {
                $em->rollback();
                $deleteService->clearModelState();

                return DeleteResult::success(
                    id: $id,
                    name: $deleteService->resolveDisplayName($record),
                    affectedRows: 0,
                    wasSkipped: true,
                    skipReason: $modelResult->getSkipReason(),
                    isSoftDeleted: $deleteService->isRecordDeleted($record),
                    deleteOption: $deleteOption,
                );
            }

            $event = null;
            if ($modelResult->getAffectedRows() > 0) {
                $event = $this->dispatchDeletionEvent(
                    $deleteService,
                    $id,
                    $record,
                    $deleteOption,
                    $modelResult,
                    $blockType,
                );
            }

            $deleteService->clearModelState();

            if ($event === null) {
                $em->rollback();

                return DeleteResult::failure(
                    errorMessage: 'Failed to delete ' . strtolower($deleteService->getLabel()),
                    errorDetails: [
                        'id' => $id,
                        'deletionOption' => $deleteOption,
                        'operation' => $modelResult->getSqlOperation()->value,
                    ],
                );
            }

            $em->commit();

            return DeleteResult::success(
                id: $id,
                name: $deleteService->resolveDisplayName($record),
                affectedRows: $modelResult->getAffectedRows(),
                wasSkipped: false,
                skipReason: '',
                isSoftDeleted: ($deleteOption === 'archive'),
                deleteOption:  $deleteOption,
                operation: 'DELETE',
            );
        } catch (Exception $e) {
            $em->rollback();
            $deleteService->clearModelState();

            $code = $e->getCode();
            if ($e->getCode() === '23000') {
                $code = 409;
            }

            return DeleteResult::failure(
                errorMessage: 'Failed to delete ' . strtolower($deleteService->getLabel()) . ': ' . $e->getMessage(),
                errorDetails: [
                    'id' => $id,
                    'exception' => $e->getTraceAsString(),
                    'code' => $code,
                    'deletionOption' => $deleteOption,
                ],
            );
        }
    }

    private function dispatchDeletionEvent(
        DeleteServiceInterface $deleteService,
        array $id,
        object $record,
        string $deleteOption,
        QueryResult $modelResult,
        ?string $blockType = null,
    ): ?EventInterface {
        $idValue = $id['value'] ?? '';

        $publicId = StringUtils::isUuid((string) $idValue) ? $idValue : null;

        $keyId = $this->isValidNumericId($idValue) ? (int) $idValue : null;
        $entityId = $deleteService->getEntityId($record, $id);

        $event = $deleteService->buildDeletionEvent(
            EventDataDTO::from(
                eventName: $deleteService->getEventName(),
                entityId: $entityId,
                record: $record,
                identifier: $id,
                deleteOption: $deleteOption,
                publicId: $publicId,
                operation: $modelResult->getSqlOperation()?->toFeedbackOperation() ?? 'skip',
                wasSkipped: $modelResult->wasSkipped(),
                blockType: $blockType,
                keyId: $keyId,
            ),
        );

        return $this->eventDispatcher->notify($event);
    }

    private function isValidNumericId(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        $filtered = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 1,
            ],
        ]);

        return $filtered !== false;
    }
}