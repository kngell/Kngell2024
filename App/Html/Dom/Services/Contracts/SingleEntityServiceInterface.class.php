<?php

declare(strict_types=1);

interface SingleEntityServiceInterface extends CacheableSectionServiceInterface
{
    /**
     * Fetch an entity by cache locator and return its response.
     *
     * Returns the default response when the entity is missing.
     */
    public function get(?string $locator = null): EntityResponseInterface;
}