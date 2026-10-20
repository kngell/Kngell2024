<?php

declare(strict_types=1);

abstract class AbstractDeleteService implements DeleteServiceInterface
{
    protected ?BlockType $blockType = null;

    // ─── Abstract Methods ───

    abstract public function findRecord(array $id): ?Entity;

    abstract public function getLabel(): string;

    abstract public function getEventName(): string;

    abstract public function resolveDisplayName(Entity $record): ?string;

    abstract public function performDelete(Entity $entity, string $deleteOption): QueryResult;

    abstract public function getEntityManager(): mixed;

    abstract public function clearModelState(): void;

    abstract public function buildDeletionEvent(EventDataDTO $dto): AbstractEvent;

    // ─── Concrete Methods ───

    public function getEntityKeyfield(): ?string
    {
        return null;
    }

    public function getEntityId(Entity $record, array $flashData): mixed
    {
        return $record->getEntityPrimarykeyValue() ?? null;
    }

    public function isRecordDeleted(Entity $record): bool
    {
        if ($record instanceof SoftDeletableInterface) {
            return $record->isDeleted();
        }
        return false;
    }

    public function setBlockType(?BlockType $blockType = null): void
    {
        $this->blockType = $blockType;
    }

    public function getBlockType(): ?BlockType
    {
        return $this->blockType;
    }

    // ─── Main Public Method ───

    public function delete(array $id, string $deleteOption = 'soft'): DeleteResult
    {
        $record = $this->findRecord($id);
        $name = $record ? $this->resolveDisplayName($record) : null;
        $entityId = $record ? $this->getEntityId($record, []) : null;

        if (!$record) {
            return DeleteResult::failure(
                errorMessage: 'Record not found',
                operation: 'DELETE',
                errorDetails: ['id' => $id],
            );
        }

        // Execute deletion
        $queryResult = $this->performDelete($record, $deleteOption);

        // Check if the operation was skipped (QueryResult has wasSkipped())
        if ($queryResult->wasSkipped()) {
            return DeleteResult::failure(
                errorMessage: $queryResult->getSkipReason() ?? 'Delete operation was skipped',
                operation: 'DELETE',
                errorDetails: [
                    'skip_reason' => $queryResult->getSkipReason(),
                    'affected_rows' => $queryResult->getAffectedRows(),
                ],
            );
        }

        // Check if the operation was successful (QueryResult has isSuccess())
        // QueryResult uses $executionStatus to track success
        if (!$queryResult->isSuccess()) {
            return DeleteResult::failure(
                errorMessage: 'Delete operation failed',
                operation: 'DELETE',
                errorDetails: [
                    'affected_rows' => $queryResult->getAffectedRows(),
                    'row_count' => $queryResult->getRowCount(),
                ],
            );
        }

        // Build and dispatch event
        $dto = $this->buildEventDataDTO($record, [
            'affected_rows' => $queryResult->getAffectedRows(),
            'delete_option' => $deleteOption,
        ]);
        $event = $this->buildDeletionEvent($dto);
        $this->dispatchEvent($event);

        return DeleteResult::success(
            id: ['key' => $this->getEntityKeyfield() ?? 'id', 'value' => $entityId],
            name: $name,
            affectedRows: $queryResult->getAffectedRows(),
            wasSkipped: false,
            skipReason: '',
            isSoftDeleted: $this->isRecordDeleted($record),
            deleteOption: $deleteOption,
            operation: 'DELETE',
            warnings: $this->collectWarnings($record),
        );
    }

    // ─── Template Methods ───

    /**
     * Build event data from the record.
     * Override this in concrete classes for custom event data.
     */
    protected function buildEventData(Entity $record): array
    {
        return [
            'entity_id' => $this->getEntityId($record, []),
            'entity_class' => get_class($record),
            'deleted_at' => date('Y-m-d H:i:s'),
            'block_type' => $this->blockType?->value,
        ];
    }

    protected function buildEventDataDTO(Entity $record, array $extraData = []): EventDataDTO
    {
        $eventData = array_merge($this->buildEventData($record), $extraData);

        return EventDataDTO::from(
            eventName: $this->getEventName(),
            entityId: $this->getEntityId($record, []),
            record: $record,
            identifier: ['key' => $this->getEntityKeyfield() ?? 'id', 'value' => $this->getEntityId($record, [])],
            eventData: $eventData,
            operation: 'delete',
            timestamp: time(),
            blockType: $this->blockType?->value,
            context: [
                'delete_option' => $this->getDefaultDeleteOption(),
                'block_type' => $this->blockType?->value,
            ],
        );
    }

    protected function collectWarnings(Entity $record): array
    {
        $warnings = [];

        if ($this->isRecordDeleted($record)) {
            $warnings[] = 'Record was soft deleted.';
        }

        return $warnings;
    }

    /**
     * Dispatch the deletion event.
     * Override in concrete classes if event dispatch is needed.
     */
    protected function dispatchEvent(AbstractEvent $event): void
    {
        // Override in concrete classes
    }

    protected function getDefaultDeleteOption(): string
    {
        return 'archive';
    }
}