<?php

declare(strict_types=1);

final class LazyTypePresenterFactoryProvider implements TypePresenterFactoryProviderInterface
{
    private ?TypePresenterFactoryResolver $resolved = null;

    /**
     * @param Closure(): TypePresenterFactoryResolver $factory
     */
    public function __construct(
        private readonly Closure $factory,
    ) {
    }

    #[Override]
    public function getPresenterFactory(): TypePresenterFactory
    {
        return $this->resolve()->create();
    }

    private function resolve(): TypePresenterFactoryResolver
    {
        return $this->resolved ??= ($this->factory)();
    }
}