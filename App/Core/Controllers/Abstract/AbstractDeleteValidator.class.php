<?php

declare(strict_types=1);

abstract class AbstractDeleteValidator implements DeleteValidatorInterface
{
    protected ?BlockType $blockType = null;

    public function validate(array $id, ?string $blockType = null): DeletionValidatorResult
    {
        $result = new DeletionValidatorResult();

        // Set block type if provided
        if ($blockType !== null) {
            $this->blockType = BlockType::tryFrom($blockType);
        }

        if (empty($id)) {
            $result->addError($this->getLabel() . ' ID is required.');
            return $result;
        }

        $record = $this->findRecord($id);

        if (!$record) {
            $result->addError($this->getLabel() . ' not found.');
            return $result;
        }

        $result->setRecord($record);
        $result->setDisplayName($this->resolveDisplayName($record));
        $result->setDisplayImage($this->resolveDisplayImage($record));

        if ($record instanceof SoftDeletableInterface && $record->isDeleted()) {
            $result->addWarning(
                $this->getLabel()
                . ' is already deleted. This operation will have no effect.',
            );
            $result->setSoftDeleted(true);
        }

        $this->populateMetadata($record, $result);
        $this->checkBusinessRules($id, $record, $result);

        return $result;
    }

    public function setBlockType(?BlockType $blockType = null): void
    {
        $this->blockType = $blockType;
    }

    abstract public function getEntityKeyfield(): ?string;

    abstract protected function getLabel(): string;

    abstract protected function findRecord(array $id): ?object;

    abstract protected function resolveDisplayName(Entity $record): ?string;

    protected function resolveDisplayImage(Entity $record): null|string|array
    {
        return null;
    }

    protected function populateMetadata(Entity $record, DeletionValidatorResult $result): void
    {
        // Default: no metadata
    }

    protected function checkBusinessRules(array $id, Entity $record, DeletionValidatorResult $result): void
    {
        // Default: no business rules
    }
}