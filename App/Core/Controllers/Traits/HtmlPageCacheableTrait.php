<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @method void logTiming(string $label)
 * @method LoggerInterface logger()
 *
 * @property App $app
 */
trait HtmlPageCacheableTrait
{
    private ?HtmlCacheManager $htmlCache = null;
    private ?HtmlCacheFactory $htmlCacheFactory = null;
    private bool $htmlCacheInitialized = false;
    private string $cacheType = 'page'; // 'page', 'section', or 'component'

    // ============================================
    // CACHE INITIALIZATION
    // ============================================

    /**
     * Initialize HTML cache with specific type.
     *
     * @param HtmlCacheFactory $htmlCacheFactory The HTML cache factory
     * @param string $type Cache type: 'page', 'section', or 'component'
     */
    protected function initializeHtmlCache(HtmlCacheFactory $htmlCacheFactory, string $type = 'page'): self
    {
        if ($this->htmlCacheInitialized) {
            return $this;
        }

        $this->htmlCacheFactory = $htmlCacheFactory;
        $this->cacheType = $type;

        $this->htmlCache = match($type) {
            'page' => $htmlCacheFactory->createPageCache(),
            'section' => $htmlCacheFactory->createSectionCache(),
            'component' => $htmlCacheFactory->createComponentCache(),
            default => $htmlCacheFactory->createPageCache(),
        };

        $this->htmlCacheInitialized = true;
        return $this;
    }

    protected function getHtmlCache(): HtmlCacheManager
    {
        if ($this->htmlCache === null) {
            throw new RuntimeException(
                'HTML cache not initialized. Call initializeHtmlCache() in your constructor.',
            );
        }
        return $this->htmlCache;
    }

    protected function hasHtmlCache(): bool
    {
        return $this->htmlCacheInitialized && $this->htmlCache !== null;
    }

    protected function getCacheType(): string
    {
        return $this->cacheType;
    }

    // ============================================
    // IDENTIFIER GENERATION
    // ============================================

    protected function getPageIdentifier(?string $controller = null, ?string $action = null): string
    {
        if ($controller !== null && $action !== null) {
            return $this->formatIdentifier($controller, $action);
        }

        // Try to get from route info
        if (isset($this->app) && method_exists($this->app, 'get')) {
            $routeInfo = $this->app->get('current.route');
            if ($routeInfo instanceof RouteInfo) {
                $controller = $routeInfo->getController();
                $action = $routeInfo->getMethod()->getName();
                return $this->formatIdentifier($controller, $action);
            }
        }

        // Fallback to debug backtrace
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
        $controller = $trace[1]['class'] ?? get_class($this);
        $action = $trace[1]['function'] ?? 'index';

        return $this->formatIdentifier($controller, $action);
    }

    protected function buildCacheKey(string $identifier, array $context = []): string
    {
        return $identifier . '_' . $this->hashContext($context);
    }

    // ============================================
    // CORE CACHE OPERATIONS
    // ============================================

    protected function getCached(string $identifier, array $context = []): ?string
    {
        $cache = $this->getHtmlCache();
        return $cache->get($identifier, $context);
    }

    protected function setCached(string $identifier, string $html, array $context = [], ?int $ttl = null): bool
    {
        $cache = $this->getHtmlCache();
        return $cache->set($identifier, $html, $context, $ttl);
    }

    protected function deleteCached(string $identifier, array $context = []): bool
    {
        $cache = $this->getHtmlCache();
        return $cache->delete($identifier, $context);
    }

    protected function deleteCachedPattern(string $pattern, array $context = []): bool
    {
        $cache = $this->getHtmlCache();
        return $cache->deletePattern($pattern, $context);
    }

    protected function clear(): bool
    {
        $cache = $this->getHtmlCache();
        return $cache->clear();
    }

    // ============================================
    // HIGH-LEVEL CACHE METHODS
    // ============================================

    /**
     * Cache a full page
     * Type: page cache
     * Invalidation: Per page.
     */
    protected function cachePage(
        callable $pageGenerator,
        ?int $ttl = null,
        ?string $customIdentifier = null,
        array $context = [],
        ?UserContext $user = null,
    ): mixed {
        if ($this->shouldBypassCache($user)) {
            $this->logTiming('Cache bypassed for page');
            return $pageGenerator();
        }

        $identifier = $customIdentifier ?? $this->getPageIdentifier();
        $cacheKey = $this->buildCacheKey($identifier, $context);

        $cached = $this->getCached($cacheKey, $context);
        if ($cached !== null) {
            $this->logTiming('Page served from cache: ' . $cacheKey);
            return $cached;
        }

        $this->logTiming('Building page: ' . $cacheKey);
        $result = $pageGenerator();
        $this->setCached($cacheKey, $result, $context, $ttl);

        return $result;
    }

    /**
     * Cache sections of a page (page-specific parts)
     * Type: section cache
     * Invalidation: Per page
     * Example: product_123_reviews, product_123_specs.
     */
    protected function cacheSections(
        array $sectionGenerators,
        ?int $ttl = null,
        ?string $customIdentifier = null,
        array $context = [],
        ?UserContext $user = null,
    ): array {
        if ($this->shouldBypassCache($user)) {
            $this->logTiming('Cache bypassed for sections');
            $results = [];
            foreach ($sectionGenerators as $section => $generator) {
                $results[$section] = $generator();
            }
            return $results;
        }

        $identifier = $customIdentifier ?? $this->getPageIdentifier();
        $cacheKey = $this->buildCacheKey($identifier, $context);

        $results = [];
        $missingSections = [];

        foreach ($sectionGenerators as $section => $generator) {
            $sectionKey = $cacheKey . '_' . $section;
            $cached = $this->getCached($sectionKey, $context);

            if ($cached !== null) {
                $results[$section] = $cached;
                $this->logTiming('Section served from cache: ' . $section);
            } else {
                $missingSections[$section] = $generator;
            }
        }

        if (!empty($missingSections)) {
            $this->logTiming('Building ' . count($missingSections) . ' sections');

            foreach ($missingSections as $section => $generator) {
                $builtSection = $generator();
                $results[$section] = $builtSection;

                $sectionKey = $cacheKey . '_' . $section;
                $this->setCached($sectionKey, $builtSection, $context, $ttl);
            }
        }

        return $results;
    }

    /**
     * Cache reusable components (global parts)
     * Type: component cache
     * Invalidation: Global (when component changes)
     * Example: global_header, global_footer, site_sidebar.
     */
    protected function cacheComponent(
        callable $componentGenerator,
        string $componentName,
        ?int $ttl = null,
        array $context = [],
        ?UserContext $user = null,
    ): mixed {
        if ($this->shouldBypassCache($user)) {
            $this->logTiming('Cache bypassed for component: ' . $componentName);
            return $componentGenerator();
        }

        // Component uses global identifier (not page-specific)
        $cacheKey = 'component_' . $componentName . '_' . $this->hashContext($context);

        $cached = $this->getCached($cacheKey, $context);
        if ($cached !== null) {
            $this->logTiming('Component served from cache: ' . $componentName);
            return $cached;
        }

        $this->logTiming('Building component: ' . $componentName);
        $result = $componentGenerator();
        $this->setCached($cacheKey, $result, $context, $ttl);

        return $result;
    }

    /**
     * Invalidate cache for a specific page.
     */
    protected function invalidatePage(?string $identifier = null, array $context = []): bool
    {
        $identifier = $identifier ?? $this->getPageIdentifier();
        $cacheKey = $this->buildCacheKey($identifier, $context);
        return $this->deleteCached($cacheKey, $context);
    }

    /**
     * Invalidate a specific component globally.
     */
    protected function invalidateComponent(string $componentName, array $context = []): bool
    {
        $cacheKey = 'component_' . $componentName . '_' . $this->hashContext($context);
        return $this->deleteCached($cacheKey, $context);
    }

    /**
     * Invalidate all components.
     */
    protected function invalidateAllComponents(): bool
    {
        return $this->deleteCachedPattern('component_*');
    }

    /**
     * Invalidate all pages matching a pattern.
     */
    protected function invalidatePattern(string $pattern, array $context = []): bool
    {
        return $this->deleteCachedPattern($pattern, $context);
    }

    // ============================================
    // UTILITY METHODS
    // ============================================

    protected function getCacheStats(): array
    {
        $cache = $this->getHtmlCache();
        return $cache->getStats();
    }

    protected function getDefaultTtl(): int
    {
        return 3600; // 1 hour default
    }

    protected function shouldBypassCache(?UserContext $user = null): bool
    {
        if ($user && $user->isLoggedIn() && $user->hasRole('admin')) {
            return true;
        }

        if (defined('DEBUG_MODE') && DEBUG_MODE === true) {
            return true;
        }

        return false;
    }

    protected function getCacheKey(string $identifier, array $context = [], ?UserContext $user = null): ?string
    {
        if ($this->shouldBypassCache($user)) {
            return null;
        }

        return $this->buildCacheKey($identifier, $context);
    }

    // ============================================
    // PRIVATE HELPERS
    // ============================================

    private function hashContext(array $context): string
    {
        if (empty($context)) {
            return 'default';
        }

        ksort($context);
        return substr(md5(json_encode($context)), 0, 8);
    }

    private function formatIdentifier(string $controller, string $action): string
    {
        $controllerName = str_replace('Controller', '', basename(str_replace('\\', '/', $controller)));
        $actionName = strtolower($action);
        return strtolower($controllerName . '_' . $actionName);
    }
}