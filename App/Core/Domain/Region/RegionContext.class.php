<?php

declare(strict_types=1);

final class RegionContext implements RegionContextInterface
{
    private ?string $resolvedRegion = null;
    private ?string $resolvedLocale = null;
    private ?array $localeData = null;
    private ?Region $regionEntity = null;
    private ?Currency $currencyEntity = null;
    private bool $isRegionExplicit = false;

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

    public function getRegionCode(): string
    {
        return $this->resolvedRegion ??= $this->resolveRegion();
    }

    public function getLocale(): string
    {
        return $this->resolvedLocale ??= $this->resolveLocale();
    }

    public function getCurrencyCode(): string
    {
        return $this->getCurrencyEntity()?->getCurrencyCode()
            ?? $this->currencyResolver->getDefaultCurrency()?->getCurrencyCode()
            ?? $this->config->defaultCurrency;
    }

    public function getRegionEntity(): ?Region
    {
        return $this->regionEntity ??= $this->regionDataProvider
            ->getRegionByCode($this->getRegionCode());
    }

    public function getCurrencyEntity(): ?Currency
    {
        return $this->currencyEntity ??= $this->currencyResolver
            ->resolveCurrencyForRegion($this->getRegionCode());
    }

    public function getLocaleData(): array
    {
        if ($this->localeData !== null) {
            return $this->localeData;
        }

        $locale = $this->getLocale();
        $regionCode = $this->getRegionCode();
        $cacheKey = "locale_data_{$locale}_{$regionCode}";

        if ($cached = $this->cache->get($cacheKey)) {
            return $this->localeData = $cached;
        }

        $data = $this->localeProvider->getLocaleData($locale);

        if ($currency = $this->getCurrencyEntity()) {
            $data['fraction_digits'] = $currency->getFractionDigits() ?? 2;
        }

        $this->cache->set($cacheKey, $data, 3600);

        return $this->localeData = $data;
    }

    public function getNumberFormat(): array
    {
        $d = $this->getLocaleData();
        return [
            'decimal_separator' => $d['decimal_separator'] ?? '.',
            'thousands_separator' => $d['thousands_separator'] ?? ',',
            'fraction_digits' => $d['fraction_digits'] ?? 2,
            'currency_position' => $d['currency_position'] ?? 'before',
        ];
    }

    public function getDateFormat(): string
    {
        return $this->getLocaleData()['date_format'] ?? 'Y-m-d';
    }

    public function getDateTimeFormat(): string
    {
        return $this->getLocaleData()['datetime_format'] ?? 'Y-m-d H:i:s';
    }

    public function getTimeFormat(): string
    {
        return $this->getLocaleData()['time_format'] ?? 'H:i:s';
    }

    public function getFirstDayOfWeek(): int
    {
        return $this->getLocaleData()['first_day_of_week'] ?? 1;
    }

    public function getTimezone(): string
    {
        return $this->getRegionEntity()?->getTimezone() ?? 'UTC';
    }

    public function getWireDateFormat(): string
    {
        return $this->config->wireDateFormat;
    }

    public function getWireDateTimeFormat(): string
    {
        return $this->config->wireDatetimeFormat;
    }

    public function getWireTimeFormat(): string
    {
        return $this->config->wireTimeFormat;
    }

    public function formatNumber(float $number, ?int $decimals = null): string
    {
        return $this->formatter->formatNumber($number, $this->getNumberFormat(), $decimals);
    }

    public function formatCurrency(float $amount, ?string $currencyCode = null): string
    {
        return $this->formatter->formatCurrency(
            $amount,
            $currencyCode ?? $this->getCurrencyCode(),
            $this->getNumberFormat(),
        );
    }

    public function formatDate(DateTimeInterface $date, ?string $format = null): string
    {
        return $this->formatter->formatDate($date, $format ?? $this->getDateFormat());
    }

    public function formatDateTime(DateTimeInterface $dateTime, ?string $format = null): string
    {
        return $this->formatter->formatDateTime($dateTime, $format ?? $this->getDateTimeFormat());
    }

    public function formatTime(DateTimeInterface $time, ?string $format = null): string
    {
        return $time->format($format ?? $this->getTimeFormat());
    }

    public function getContextForProductPrice(): array
    {
        $regionCode = $this->getRegionCode();

        return [
            'region_code' => $regionCode,
            'currency_code' => $this->getCurrencyCode(),
            'currency_id' => $this->getCurrencyEntity()?->getId(),
            'locale' => $this->getLocale(),
            'price_includes_tax' => $this->taxPolicy->priceIncludesTax($regionCode),
            'tax_rate' => $this->taxPolicy->taxRate($regionCode),
        ];
    }

    public function isRegionExplicit(): bool
    {
        $this->getRegionCode();
        return $this->isRegionExplicit;
    }

    public function clearCache(): void
    {
        $this->resolvedRegion = null;
        $this->resolvedLocale = null;
        $this->localeData = null;
        $this->regionEntity = null;
        $this->currencyEntity = null;
        $this->isRegionExplicit = false;
    }

    private function resolveRegion(): string
    {
        $resolved = $this->regionResolver->resolve();
        $this->isRegionExplicit = $this->regionResolver->hasExplicitRegion();

        if ($resolved && $this->regionDataProvider->isValidRegion($resolved)) {
            return strtoupper($resolved);
        }

        if (!$this->regionDataProvider->isValidRegion($this->config->defaultRegion)) {
            throw new InvalidArgumentException(
                sprintf(
                    'Invalid default_region "%s" in app.yaml.',
                    $this->config->defaultRegion,
                ),
            );
        }

        return $this->config->defaultRegion;
    }

    private function resolveLocale(): string
    {
        $regionCode = $this->getRegionCode();

        if ($locale = $this->localeProvider->getLocaleForRegion($regionCode)) {
            if ($this->localeProvider->isValidLocale($locale)) {
                return $locale;
            }
        }

        if ($this->config->defaultLocale
            && $this->localeProvider->isValidLocale($this->config->defaultLocale)
        ) {
            return $this->config->defaultLocale;
        }

        if ($locale = $this->localeProvider->getDefaultLocale()) {
            if ($this->localeProvider->isValidLocale($locale)) {
                return $locale;
            }
        }

        return $this->config->defaultLocale;
    }
}