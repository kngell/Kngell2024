<?php

declare(strict_types=1);

use Psr\Log\LogLevel;

class LoggerFactory
{
    public static function create(): CustomLogger
    {
        $isProduction = ($_ENV['APP_ENV'] ?? 'development') === 'production';

        return new CustomLogger(
            logFile: $_ENV['LOG_FILE'] ?? STORAGE . 'logs' . DS . 'app.log',
            displayInBrowser: (bool) ($_ENV['LOG_DISPLAY_BROWSER'] ?? !$isProduction),
            debugLevel: $isProduction ? 0 : 1,
            enabled: (bool) ($_ENV['LOG_ENABLED'] ?? true),
            minLevel: self::resolveLogLevel($_ENV['LOG_LEVEL'] ?? LogLevel::DEBUG),
            maxFileSize: self::resolveMaxFileSize((float) ($_ENV['LOG_ROTATE_SIZE_MB'] ?? 10)),
            maxBackups: max(0, (int) ($_ENV['LOG_ROTATE_BACKUPS'] ?? 5)),
        );
    }

    private static function resolveLogLevel(string $level): string
    {
        $level = strtolower(trim($level));

        return in_array($level, self::levels(), true) ? $level : LogLevel::DEBUG;
    }

    private static function resolveMaxFileSize(float $sizeMb): int
    {
        return $sizeMb > 0 ? (int) round($sizeMb * 1048576) : CustomLogger::MAX_FILE_SIZE;
    }

    private static function levels(): array
    {
        return [
            LogLevel::EMERGENCY,
            LogLevel::ALERT,
            LogLevel::CRITICAL,
            LogLevel::ERROR,
            LogLevel::WARNING,
            LogLevel::NOTICE,
            LogLevel::INFO,
            LogLevel::DEBUG,
        ];
    }
}