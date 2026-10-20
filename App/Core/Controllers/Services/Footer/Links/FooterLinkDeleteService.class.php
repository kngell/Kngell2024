<?php

declare(strict_types=1);

final class FooterLinkDeleteService extends AbstractDeleteService
{
    public function __construct(
        private readonly FooterMenuLinkModel $model,
        private ObfuscatorManager $obfuscator,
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
     * @param FooterMenuLink $record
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

    /** @param FooterMenuLink $record */
    protected function buildEventData(Entity $record): array
    {
        return [
            'id' => $record->getEntityPrimarykeyValue(),
            'name' => $record->getTitle(),
            'created_at' => $record->getCreatedAt(),
            'updated_at' => $record->getUpdatedAt(),
            'is_active' => $record->getIsActive(),
        ];
    }

    public function buildDeletionEvent(
        EventDataDTO $dto,
    ): AbstractEvent {
        return new FooterMenuLinkEvent($dto);
    }

    public function getEntityId(Entity $record, array $flashData): mixed
    {
        $incomingId = $flashData['column_id'] ?? null;

        if ($incomingId !== null) {
            $realId = $this->obfuscator->deobfuscate($incomingId);
            if (is_int($realId)) {
                return $realId;
            }
        }
        return $record->getEntityPrimarykeyValue();
    }
}
