<?php

declare(strict_types=1);
abstract class AbstractBaseEntityResponse extends AbstractDTOBaseResponse implements EntityResponseInterface
{
    public function __construct(
        array $image = [],
        protected readonly ?Entity $entity = null,
        bool $isDefault = false,
    ) {
        parent::__construct($image, $isDefault);
    }

    public function getEntity(): ?Entity
    {
        return $this->entity;
    }

    public function hasEntity(): bool
    {
        return $this->entity !== null && !$this->isDefault;
    }

    public function getImage(): array
    {
        return $this->image;
    }
}