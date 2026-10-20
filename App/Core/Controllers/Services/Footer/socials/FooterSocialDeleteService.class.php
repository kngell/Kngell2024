<?php

declare(strict_types=1);

final class FooterSocialDeleteService extends AbstractDeleteService
{
    public function __construct(
        private readonly FooterSocialModel $model,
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
        return DeletionLabel::FOOTER_SOCIAL->value;
    }

    public function getEventName(): string
    {
        return strtolower($this->entityClass()) . '.deleted';
    }

    /**
     * @param FooterSocial $record
     *
     * @return string
     */
    public function resolveDisplayName(Entity $record): string
    {
        return $record->getName();
    }

    /**
     * @param FooterSocial $entity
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

    /** @param FooterSocial $record */
    protected function buildEventData(Entity $record): array
    {
        return [
            'cat_id' => $record->getEntityPrimarykeyValue(),
            'public_id' => null,
            'name' => $record->getName(),
            'created_at' => $record->getCreatedAt(),
            'updated_at' => $record->getUpdatedAt(),
            'is_active' => $record->getIsActive(),
        ];
    }

    public function buildDeletionEvent(
        EventDataDTO $dto,
    ): AbstractEvent {
        return new FooterSocialEvent($dto);
    }

    private function entityClass(): string
    {
        return FooterSocial::class;
    }
}
