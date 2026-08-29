<?php

declare(strict_types=1);

class RateLimitCheckValidator extends AbstractValidator
{
    private const int MAX_ATTEMPTS = 5;
    private const int WINDOW_MINUTES = 15;

    private CacheInterface $cache;

    public function __construct(
        private readonly array $errorParams,
        private readonly string $display,
        private readonly mixed $inputValue,
        private readonly mixed $ruleValue = null,
    ) {
        // Get cache from container or create default
        $this->cache = $this->getCache();
    }

    public function validate(): array|string|bool
    {
        // If ruleValue is false or explicitly disabled, skip validation
        if ($this->ruleValue === false || $this->ruleValue === 'false') {
            return false;
        }

        // Get IP address
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ??
              $_SERVER['REMOTE_ADDR'] ??
              'unknown';

        // Clean IP (take first IP if forwarded)
        if (str_contains($ip, ',')) {
            $ips = array_map('trim', explode(',', $ip));
            $ip = $ips[0];
        }

        $key = "rate_limit:checkout:{$ip}";

        // Get current attempts
        $attempts = $this->cache->get($key, 0);

        // Get max attempts from ruleValue or use default
        $maxAttempts = is_numeric($this->ruleValue) ? (int) $this->ruleValue : self::MAX_ATTEMPTS;

        if ($attempts >= $maxAttempts) {
            return $this->errorMessage(
                sprintf(
                    $this->errorParams['message'] ?? 'Too many attempts. Please try again later.',
                    $this->display,
                    $maxAttempts,
                ),
                $this->errorParams['classes'],
            );
        }

        // Increment attempts (will be saved after successful validation)
        // This should be done in the controller after validation passes
        return false;
    }

    private function getCache(): CacheInterface
    {
        // You can inject this via constructor or use a service locator
        // For now, create a simple in-memory cache
        return new ArrayCache();
    }

    /**
     * Increment attempt count (call this after validation fails).
     */
    public static function incrementAttempts(CacheInterface $cache, string $ip): void
    {
        $key = "rate_limit:checkout:{$ip}";
        $attempts = $cache->get($key, 0);
        $cache->set($key, $attempts + 1, self::WINDOW_MINUTES * 60);
    }

    /**
     * Reset attempt count (call this after successful checkout).
     */
    public static function resetAttempts(CacheInterface $cache, string $ip): void
    {
        $key = "rate_limit:checkout:{$ip}";
        $cache->delete($key);
    }
}