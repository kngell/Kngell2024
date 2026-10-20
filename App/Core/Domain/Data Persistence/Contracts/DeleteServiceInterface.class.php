<?php

declare(strict_types=1);

interface DeleteServiceInterface
{
    public function findRecord(array $id): ?Entity;

    public function getLabel(): string;

    public function getEventName(): string;

    public function resolveDisplayName(Entity $record): ?string;

    public function performDelete(Entity $entity, string $deleteOption): QueryResult;

    public function getEntityManager(): mixed;

    public function clearModelState(): void;

    public function buildDeletionEvent(EventDataDTO $dto): AbstractEvent;

    public function getEntityId(Entity $record, array $flashData): mixed;

    public function isRecordDeleted(Entity $record): bool;

    public function getEntityKeyfield(): ?string;

    public function setBlockType(?BlockType $blockType = null): void;
}