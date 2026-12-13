<?php

declare(strict_types=1);

interface CollectionEntityServiceInterface extends CacheableSectionServiceInterface
{
    /**
     * Fetch a collection of entities by cache locator and return responses.
     *
     * Returns the default response list when no entities exist.
     *
     * @return EntityResponseInterface[]
     */
    public function get(?string $locator = null): array;
}