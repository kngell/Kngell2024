<?php

declare(strict_types=1);

final class ObfuscationUtils
{
    private function __construct()
    {
    }

    public static function isObfuscated(mixed $value): bool
    {
        return is_string($value) && $value !== '' && ObfuscatorConfig::hasPrefix($value);
    }

    public static function stripPrefix(string $value): string
    {
        return ObfuscatorConfig::stripPrefix($value);
    }

    public static function getStrategyFromPrefix(string $value): string
    {
        return ObfuscatorConfig::getStrategyFromPrefix($value);
    }

    public static function addPrefix(string $rawId, ?string $strategy = null): string
    {
        return ObfuscatorConfig::addPrefix($rawId, $strategy);
    }

    // public static function extractRawId(mixed $value): mixed
    // {
    //     if (!self::isObfuscated($value)) {
    //         return $value;
    //     }

    //     $stripped = self::stripPrefix((string) $value);
    //     if (is_numeric($stripped)) {
    //         return (int) $stripped;
    //     }

    //     return $stripped;
    // }
    public static function extractRawId(mixed $value): mixed
    {
        if (!self::isObfuscated($value)) {
            return $value;
        }
        $stripped = self::stripPrefix((string) $value);
        if (is_numeric($stripped)) {
            return (int) $stripped;
        }
        return $stripped;
    }
}