<?php

declare(strict_types=1);

final class RegionContextFactory implements RegionContextFactoryInterface
{
    public function __construct(
        private RegionResolver $regionResolver,
        private RegionDataProviderInterface $regionDataProvider,
        private CurrencyResolverInterface $currencyResolver,
        private FormatterInterface $formatter,
        private LocaleProviderInterface $localeProvider,
        private CacheInterface $cache,
        private TaxPolicyInterface $taxPolicy,
        private RegionContextConfig $config,
    ) {
    }

    public function create(): RegionContextInterface
    {
        return new RegionContext(
            regionResolver: $this->regionResolver,
            regionDataProvider: $this->regionDataProvider,
            currencyResolver: $this->currencyResolver,
            formatter: $this->formatter,
            localeProvider: $this->localeProvider,
            cache: $this->cache,
            taxPolicy: $this->taxPolicy,
            config: $this->config,
        );
    }
}