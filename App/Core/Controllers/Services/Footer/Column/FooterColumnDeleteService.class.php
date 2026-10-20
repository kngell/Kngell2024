<?php

declare(strict_types=1);

final class FooterColumnDeleteService extends AbstractDeleteService
{
    public function __construct(
        private readonly FooterMenuColumnModel $model,
    ) {
    }

    public function getEntityKeyfield(): ?string
    {
        return $this->model->getEntityKeyfield();
    }

    public function findRecord(array $id): ?object
    {
        return $this->model->getById($id['value'])?->asClass();
    }

    public function getLabel(): string
    {
        return DeletionLabel::FOOTER_MENU_COLUMN->value;
    }

    public function getEventName(): string
    {
        return 'footermenucolumn.deleted';
    }

    /**
     * @param FooterMenuColumn $record
     *
     * @return string
     */
    public function resolveDisplayName(Entity $record): string
    {
        return $record->getTitle();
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

    /** @param FooterMenuColumn $record */
    protected function buildEventData(Entity $record): array
    {
        return [
            'cat_id' => $record->getEntityPrimarykeyValue(),
            'public_id' => null,
            'name' => $record->getTitle(),
            'created_at' => $record->getCreatedAt(),
            'updated_at' => $record->getUpdatedAt(),
            'is_active' => $record->getIsActive(),
        ];
    }

    public function buildDeletionEvent(
        EventDataDTO $dto,
    ): AbstractEvent {
        return new FooterMenuColumEvent($dto);
    }
}
