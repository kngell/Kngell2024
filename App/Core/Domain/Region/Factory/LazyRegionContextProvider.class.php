<?php

declare(strict_types=1);

final class LazyRegionContextProvider implements RegionContextProviderInterface
{
    private ?RegionContextFactory $resolved = null;

    /**
     * @param Closure(): RegionContextFactory $factory
     */
    public function __construct(
        private readonly Closure $factory,
    ) {
    }

    public function getRegionContext(): RegionContextInterface
    {
        return $this->resolve()->create();
    }

    private function resolve(): RegionContextFactory
    {
        return $this->resolved ??= ($this->factory)();
    }
}