<?php

declare(strict_types=1);

abstract class AbstractBaseEntityResponse implements EntityResponseInterface
{
    public function __construct(
        protected readonly array $image,
        protected readonly ?Entity $entity = null,
        protected readonly bool $isDefault = false,
    ) {
    }

    #[Override]
    public function getImage(): array
    {
        return $this->image;
    }

    #[Override]
    public function getImageAlt(): ?string
    {
        return $this->image['fallback']['alt'] ?? null;
    }

    #[Override]
    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    #[Override]
    public function getEntity(): ?Entity
    {
        return $this->entity;
    }

    #[Override]
    public function hasEntity(): bool
    {
        return $this->entity !== null && !$this->isDefault;
    }

    /**
     * @return ReadServiceResponseInterface[]
     */
    #[Override]
    public function getChildReadModels(
        ?HtmlSectionPresentationService $presentation = null,
    ): array {
        return [];
    }

    abstract public function getPresentationData(
        ?HtmlSectionPresentationService $presentation = null,
    ): array;
}