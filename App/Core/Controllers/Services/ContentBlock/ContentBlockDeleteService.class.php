<?php

declare(strict_types=1);

class ContentBlockDeleteService extends AbstractDeleteService
{
    private ?BlockType $blocktype = null;

    public function __construct(
        private ContentBlockModel $model,
    ) {
    }

    public function getEntityKeyfield(): ?string
    {
        return $this->model->getEntityKeyfield();
    }

    public function setBlockType(?BlockType $blockType = null): void
    {
        $this->blocktype = $blockType;
    }

    public function findRecord(array $id): ?ContentBlock
    {
        return $this->model->getById($id['value'])?->asClass();
    }

    public function getLabel(): string
    {
        if ($this->blocktype === null) {
            throw new InvalidArgumentException('Invalid block type: ' . $this->blocktype?->value);
        }
        return DeletionLabel::CONTENT_BLOCK->getLabel($this->blocktype);
    }

    public function getEventName(): string
    {
        return 'contentblock.deleted';
    }

    public function resolveDisplayName(object $record): string
    {
        /* @var ContentBlock $record */
        return $record->getTitle();
    }

    public function buildDeletionEvent(
        EventDataDTO $dto,
    ): AbstractEvent {
        return new ContentBlockEvent($dto);
    }

    public function performDelete(Entity $entity, string $deleteOption): QueryResult
    {
        return $this->model->deleteWithOptions([
            'key' => $entity->getEntityKeyField(),
            'value' => $entity->getEntityPrimarykeyValue(),
        ], $deleteOption);
    }

    public function getEntityManager(): mixed
    {
        return $this->model->getEntityManager();
    }

    public function clearModelState(): void
    {
        $this->model->clearState();
    }
}