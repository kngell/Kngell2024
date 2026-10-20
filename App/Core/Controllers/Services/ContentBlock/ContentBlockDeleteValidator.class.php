<?php

declare(strict_types=1);

class ContentBlockDeleteValidator extends AbstractDeleteValidator
{
    public function __construct(
        private ContentBlockModel $model,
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
        if ($this->blockType === null) {
            return DeletionLabel::CONTENT_BLOCK->value;
        }
        return DeletionLabel::CONTENT_BLOCK->getLabel($this->blockType);
    }

    #[Override]
    protected function findRecord(array $id): ?ContentBlock
    {
        return $this->model->one([$id['key'] => $id['value']])?->asClass();
    }

    #[Override]
    protected function resolveDisplayName(Entity $record): ?string
    {
        if (!$record instanceof ContentBlock) {
            return null;
        }
        return $record->getTitle();
    }

    #[Override]
    protected function resolveDisplayImage(Entity $record): null|string|array
    {
        if (!$record instanceof ContentBlock) {
            return null;
        }

        $blockMetadata = $record->getBlockMetadata();
        $blockType = $record->getBlockType();

        return match ($blockType) {
            BlockType::HERO,
            BlockType::SMALL_BANNER,
            BlockType::BIG_BANNER => $blockMetadata['image']['url'] ?? null,
            default => null,
        };
    }

    #[Override]
    protected function populateMetadata(Entity $record, DeletionValidatorResult $result): void
    {
        if (!$record instanceof ContentBlock) {
            return;
        }
        $result->setMetadata('title', $record->getTitle());
        $result->setMetadata('page_target', $record->getPageTarget());
    }

    #[Override]
    protected function checkBusinessRules(array $id, Entity $record, DeletionValidatorResult $result): void
    {
        if (!$record instanceof ContentBlock) {
            return;
        }

        if ($this->isLinkedToActivePage($id)) {
            $result->addWarning(
                'This content block is linked to an active page. '
                . 'The page will display a fallback section.',
            );
        }

        if ($record->getIsActive()) {
            $result->addWarning(
                'This content block is currently active and visible.',
            );
        }
    }

    private function isLinkedToActivePage(array $id): bool
    {
        // TODO: Implement
        return false;
    }
}