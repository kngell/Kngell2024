<?php

declare(strict_types=1);
/**
 * @method FlashInterface getFlash()
 */
trait CacheInvalidationAwareTrait
{
    protected function invalidateCacheIfFlagged(string $controllerClass, string $method): void
    {
        if ($this->getFlash()->consumeFlag(FlashFlagKey::INVALIDATE_CACHE)) {
            $this->logTiming('Cache invalidation flag detected');

            $this->invalidateCache(
                controllerClass: $controllerClass,
                action: $method,
            );

            $this->logTiming('Cache invalidated for: ' . $controllerClass . '::' . $method);
        }
    }

    protected function hasCacheInvalidationFlag(): bool
    {
        return $this->getFlash()->hasFlag(FlashFlagKey::INVALIDATE_CACHE);
    }

    protected function debugCacheInvalidationFlag(): void
    {
        $flags = $this->getFlash()->getAllFlags();
        if (!empty($flags)) {
            $this->logTiming('Current flags: ' . implode(', ', $flags));
        }
    }
}