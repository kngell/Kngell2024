<?php

declare(strict_types=1);

trait AppConfigGettersAndSettersTrait
{
    private array $errorHandling = [];
    private ?int $errorLevel = null;
    private array $session = [];
    private ?string $newSessionDriver = null;
    private bool $isSessionGlobal = false;
    private ?string $globalSessionKey = null;
    private array $cookie = [];
    private array $cache = [];
    private bool $isCacheGlobal = false;
    private ?string $globalCacheKey = null;
    private ?string $newCacheDriver = null;
    private array $routes = [];
    private ?string $routeHandler = null;
    private ?string $newRouter = null;
    private array $containerProviders = [];
    private bool $isCli = false;
    // ─── App-level scalars ────────────────────────────────────────────

    public function getAppName(): string
    {
        return $this->config['app']['app_name'] ?? 'Application';
    }

    public function getAppVersion(): string
    {
        return $this->config['app']['app_version'] ?? '1.0.0';
    }

    public function isDebug(): bool
    {
        return (bool) ($this->config['app']['debug'] ?? false);
    }

    public function getEnvironment(): string
    {
        return $this->config['app']['environment'] ?? 'production';
    }

    // ─── Settings ─────────────────────────────────────────────────────

    public function getSettings(): array
    {
        if (empty($this->config['settings'])) {
            throw new InvalidArgumentException(
                'Missing "settings" section in app.yaml (default_charset, default_timezone are required).',
            );
        }
        return $this->config['settings'];
    }

    // ─── Region typed slice ───────────────────────────────────────────

    public function getRegionContextConfig(): RegionContextConfig
    {
        $html = $this->config['html'] ?? [];

        return new RegionContextConfig(
            defaultRegion:      $this->config['default_region'] ?? 'US',
            defaultLocale:      $this->config['default_locale'] ?? 'en_US',
            defaultCurrency:    $this->config['default_currency'] ?? 'USD',
            wireDateFormat:     $html['wire_date_format'] ?? 'Y-m-d',
            wireDatetimeFormat: $html['wire_datetime_format']
                                ?? $html['wire_datetime_local_format']
                                ?? 'Y-m-d\TH:i',
            wireTimeFormat:     $html['wire_time_format'] ?? 'H:i',
        );
    }

    public function getDefaultLocale(): string
    {
        return $this->config['default_locale'] ?? 'en_US';
    }

    public function getBuiltinLocaleData(): array
    {
        return $this->config['builtin_locale_data'] ?? [];
    }

    // ─── Validation ───────────────────────────────────────────────────

    public function getValidationConfig(): array
    {
        return $this->config['validation'] ?? [];
    }

    // ─── Security ─────────────────────────────────────────────────────

    public function getSecurityConfig(): array
    {
        return $this->config['security'] ?? [];
    }

    public function getPreviousUrlIgnoreList(): array
    {
        return $this->config['security']['excluded_paths']['previous_url_ignore'] ?? [];
    }

    public function getSafeRedirectExcludeList(): array
    {
        return $this->config['security']['excluded_paths']['safe_redirect_exclude'] ?? [];
    }

    // ─── Error handling ───────────────────────────────────────────────

    public function getErrorHandling(): array
    {
        return $this->errorHandling;
    }

    public function getErrorHandlerLevel(): mixed
    {
        return $this->errorLevel;
    }

    // ─── Routes ───────────────────────────────────────────────────────

    public function getRoutes(): array
    {
        if (empty($this->routes)) {
            throw new InvalidArgumentException('No routes detected within your routes.yml file.');
        }
        return $this->routes;
    }

    public function getRouteHandler(): string
    {
        if ($this->routeHandler === null) {
            throw new InvalidArgumentException('Please set your route handler.');
        }
        return $this->routeHandler;
    }

    public function getRouter(): string
    {
        if ($this->newRouter === null) {
            throw new InvalidArgumentException('No new router object was defined.');
        }
        return $this->newRouter;
    }

    // ─── Cache ────────────────────────────────────────────────────────

    public function getCache(): array
    {
        return $this->cache;
    }

    public function getCacheIdentifier(): string
    {
        return $this->cache['cache_name'] ?? '';
    }

    public function getCacheDriver(): string
    {
        return $this->newCacheDriver ?? '';
    }

    public function isCacheGlobal(): bool
    {
        return $this->isCacheGlobal;
    }

    public function getGlobalCacheKey(): ?string
    {
        return $this->globalCacheKey;
    }

    // ─── Session ──────────────────────────────────────────────────────

    public function getSession(): array
    {
        if (empty($this->session)) {
            throw new InvalidArgumentException('You have no session configuration. This is required.');
        }
        return $this->session;
    }

    public function getSessionDriver(): string
    {
        if (empty($this->session)) {
            throw new InvalidArgumentException('You have no session configuration. This is required.');
        }
        return $this->newSessionDriver ?? '';
    }

    public function isSessionGlobal(): bool
    {
        return $this->isSessionGlobal;
    }

    public function getGlobalSessionKey(): ?string
    {
        return $this->globalSessionKey;
    }

    // ─── Cookie ───────────────────────────────────────────────────────

    public function getCookie(): array
    {
        return $this->cookie;
    }

    // ─── Container providers ──────────────────────────────────────────

    public function getContainerProviders(): array
    {
        return $this->containerProviders;
    }

    // ─── CLI flag ─────────────────────────────────────────────────────

    public function isCli(): bool
    {
        return $this->isCli;
    }
}