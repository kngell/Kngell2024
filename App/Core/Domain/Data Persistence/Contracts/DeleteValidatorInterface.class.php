<?php

declare(strict_types=1);

interface DeleteValidatorInterface
{
    public function validate(array $id, ?string $blockType = null): DeletionValidatorResult;

    public function getEntityKeyfield(): ?string;

    public function setBlockType(?BlockType $blockType = null): void;
}