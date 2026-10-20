<?php

declare(strict_types=1);

class CategoryDeleteValidator extends AbstractDeleteValidator
{
    public function __construct(
        private CategoryModel $model,
    ) {
    }

    #[Override]
    public function getEntityKeyfield(): ?string
    {
        return $this->model->getEntityKeyfield();
    }

    #[Override]
    protected function getLabel(): string
    {
        return DeletionLabel::CATEGORY->value;
    }

    #[Override]
    protected function findRecord(array $id): ?Category
    {
        return $this->model->one([$id['key'] => $id['value']])?->asClass();
    }

    #[Override]
    protected function resolveDisplayName(Entity $record): ?string
    {
        if (!$record instanceof Category) {
            return null;
        }
        return $record->getName();
    }

    #[Override]
    protected function resolveDisplayImage(Entity $record): ?string
    {
        if (!$record instanceof Category) {
            return null;
        }
        return $record->getImageUrl();
    }

    #[Override]
    protected function populateMetadata(Entity $record, DeletionValidatorResult $result): void
    {
        if (!$record instanceof Category) {
            return;
        }
        $result->setMetadata('title', $record->getName());
        $result->setMetadata('page_target', '');
    }

    #[Override]
    protected function checkBusinessRules(array $id, Entity $record, DeletionValidatorResult $result): void
    {
        if (!$record instanceof Category) {
            return;
        }

        if ($this->isLinkedToActivePage($id)) {
            $result->addWarning(
                'This Category section is linked to an active page. '
                . 'The page will display a fallback section.',
            );
        }

        if ($record->getIsActive()) {
            $result->addWarning(
                'This Category section is currently active and visible.',
            );
        }
    }

    private function isLinkedToActivePage(array $id): bool
    {
        // TODO: Implement
        return false;
    }
}