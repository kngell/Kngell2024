<?php

declare(strict_types=1);

final class FooterAboutDeleteService extends AbstractDeleteService
{
    public function __construct(
        private readonly FooterAboutModel $model,
    ) {
    }

    public function getEntityKeyfield(): ?string
    {
        return $this->model->getEntityKeyfield();
    }

    public function findRecord(array $id): ?Entity
    {
        return $this->model->getById($id['value'])?->asClass();
    }

    public function getLabel(): string
    {
        return DeletionLabel::FOOTER_ABOUT->value;
    }

    public function getEventName(): string
    {
        return strtolower($this->entityClass()) . '.deleted';
    }

    /**
     * @param FooterAbout $record
     *
     * @return null|string
     */
    public function resolveDisplayName(Entity $record): ?string
    {
        return null;
    }

    /**
     * @param FooterAbout $entity
     * @param string $deleteOption
     *
     * @return QueryResult
     */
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

    public function buildDeletionEvent(
        EventDataDTO $dto,
    ): AbstractEvent {
        return new FooterSocialEvent($dto);
    }

    /** @param FooterAbout $record */
    protected function buildEventData(Entity $record): array
    {
        return [
            'cat_id' => $record->getEntityPrimarykeyValue(),
            'public_id' => null,
            'name' => null,
            'created_at' => $record->getCreatedAt(),
            'updated_at' => $record->getUpdatedAt(),
            'is_active' => $record->getIsActive(),
        ];
    }

    private function entityClass(): string
    {
        return FooterAbout::class;
    }
}