<?php

declare(strict_types=1);

class RegularPageProvider extends BaseSectionProvider
{
    public function __construct(
        private readonly RegularPageConfig $config,
        IconBuilder $iconBuilder,
        ContainerInterface $container,
    ) {
        parent::__construct($config, $iconBuilder, $container);
    }

    public function getSectionEnumClass(): string
    {
        return $this->config->getEnumClass();
    }
}
