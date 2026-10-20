<?php

declare(strict_types=1);

final class AppConfig
{
    use BootstrapTrait;
    use AppConfigGettersAndSettersTrait;

    public const APP_MIN_VERSION = '8.2.11';
    public const APP_CORE_VERSION = '1.0.0';

    private array $errorHandling = [];
    private ?int $errorLevel = null;
    private array $config = [];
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
    private static ?self $instance = null;

    private function __construct()
    {
        $this->isCli = php_sapi_name() === 'cli';
    }

    final public function setup(): self
    {
        $this->setConfig(YamlFile::loadFile('app'))
            ->setErrorHandler(E_ALL)
            ->setSession(null, true)
            ->setCookie(CookieConfig::baseConfig())
            ->setCache(null, true)
            ->setRoutes(YamlFile::loadFile('routes'))
            ->setContainerProviders(YamlFile::loadFile('providers'));

        return $this;
    }

    public function setConfig(array $ymlApp): self
    {
        $this->config = $ymlApp;
        return $this;
    }

    public function setErrorHandler(mixed $level = null): self
    {
        if (isset($this->config['error_handler'])) {
            $handlers = $this->config['error_handler'];
            $this->errorHandling = [
                'error' => $this->resolveCallable($handlers['error']),
                'exception' => $this->resolveCallable($handlers['exception']),
            ];
        } else {
            $this->errorHandling = [
                'error' => static fn ($errno, $errstr, $errfile, $errline) => true,
                'exception' => static fn (Throwable $e) => throw $e,
            ];
        }
        $this->errorLevel = $level;
        return $this;
    }

    public function setSession(
        ?string $newSessionDriver = null,
        bool $isGlobal = false,
        ?string $globalKey = null,
    ): self {
        $this->session = !empty($this->config['session'])
            ? $this->config['session']
            : SessionConfig::baseConfiguration();

        $this->newSessionDriver = $newSessionDriver ?? $this->getDefaultSessionDriver();
        $this->isSessionGlobal = $isGlobal;
        $this->globalSessionKey = $globalKey;
        return $this;
    }

    public function setCookie(array $ymlCookie = []): self
    {
        $this->cookie = $ymlCookie;
        return $this;
    }

    public function setCache(
        ?string $newCacheDriver = null,
        bool $isGlobal = false,
        ?string $globalKey = null,
    ): self {
        $this->cache = !empty($this->config['cache'])
            ? $this->config['cache']
            : (new CacheConfig())->baseConfiguration();

        $this->newCacheDriver = $newCacheDriver ?? $this->getDefaultCacheDriver();
        $this->isCacheGlobal = $isGlobal;
        $this->globalCacheKey = $globalKey;
        return $this;
    }

    public function setRoutes(
        array $ymlRoutes,
        ?string $routeHandler = null,
        ?string $newRouter = null,
    ): self {
        $this->routes = $ymlRoutes;
        $this->routeHandler = $routeHandler ?? $this->defaultRouteHandler();
        $this->newRouter = $newRouter ?? '';
        return $this;
    }

    public function setContainerProviders(array $ymlProviders): self
    {
        $this->containerProviders = $ymlProviders;
        return $this;
    }

    private function resolveCallable(string $handler): callable
    {
        if (str_contains($handler, '::')) {
            [$class, $method] = explode('::', $handler);
            if (!class_exists($class) || !method_exists($class, $method)) {
                throw new RuntimeException("Invalid error handler: {$handler}");
            }
            return [$class, $method];
        }
        throw new RuntimeException("Invalid handler format: {$handler}");
    }

    private function defaultRouteHandler(): string
    {
        return '/';
    }

    private function getDefaultCacheDriver(): string
    {
        return $this->getDefaultSettings($this->getCache());
    }

    private function getDefaultSessionDriver(): string
    {
        return $this->getDefaultSettings($this->getSession());
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }
}