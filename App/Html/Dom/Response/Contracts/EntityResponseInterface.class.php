<?php

declare(strict_types=1);

interface EntityResponseInterface extends ReadServiceResponseInterface, DTOResponseInterface
{
    public function getEntity(): ?Entity;

    public function hasEntity(): bool;

    /**
     * @return ReadServiceResponseInterface[]
     */
    public function getChildReadModels(
        ?HtmlSectionPresentationService $presentation = null,
    ): array;
}