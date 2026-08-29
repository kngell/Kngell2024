<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @method string getPageIdentifier(?string $controller = null, ?string $method = null)
 * @method bool deleteCached(string $identifier, array $context = [])
 * @method bool deleteCachedPattern(string $pattern, array $context = [])
 * @method bool deleteAllContexts(string $identifier)
 * @method bool hasHtmlCache()
 * @method LoggerInterface logger()
 */
trait CacheInvalidationTrait
{
    // ============================================
    // CONTROLLER-FRIENDLY INVALIDATION
    // ============================================

    protected function invalidateCache(string $controllerClass, string $action): bool
    {
        $identifier = $this->getPageIdentifier($controllerClass, $action);
        // ✅ Use deleteCached() instead of deleteCachedPage()
        return $this->deleteCached($identifier);
    }

    /**
     * Invalidate multiple caches at once
     * Usage: $this->invalidateCaches([
     *     ShoppingCartController::class => ['index'],
     *     ProductController::class => ['detail', 'list'],
     * ]);.
     */
    protected function invalidateCaches(array $pages): bool
    {
        $success = true;
        foreach ($pages as $controller => $actions) {
            foreach ($actions as $action) {
                if (!$this->invalidateCache($controller, $action)) {
                    $success = false;
                }
            }
        }
        return $success;
    }

    /**
     * Invalidate by identifier directly
     * Usage: $this->invalidateById('shoppingcart_index');.
     */
    protected function invalidateById(string $identifier): bool
    {
        // ✅ Use deleteCached() instead of deleteCachedPage()
        return $this->deleteCached($identifier);
    }

    protected function invalidateByIds(array $identifiers): bool
    {
        $success = true;
        foreach ($identifiers as $identifier) {
            if (!$this->deleteCached($identifier)) {
                $success = false;
            }
        }
        return $success;
    }

    protected function invalidateAll(string $identifier): bool
    {
        return $this->deleteAllContexts($identifier);
    }

    protected function invalidatePatterns(array $patterns): bool
    {
        $success = true;
        foreach ($patterns as $pattern) {
            if (!$this->deleteCachedPattern($pattern)) {
                $success = false;
            }
        }
        return $success;
    }
}