<?php

declare(strict_types=1);

final readonly class RegionContextConfig
{
    public function __construct(
        public string $defaultRegion,
        public string $defaultLocale,
        public string $defaultCurrency,
        public string $wireDateFormat,
        public string $wireDatetimeFormat,
        public string $wireTimeFormat,
    ) {
    }
}