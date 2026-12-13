<?php

declare(strict_types=1);

final class ErrorToExceptionConverter
{
    /**
     * Notices and deprecations are logged, never thrown. Turning them
     * into ErrorExceptions re-enters ExceptionHandler::handle(), which
     * then tries to call http_response_code() again — the exact
     * trigger for the "Calling http_response_code() after
     * header('HTTP/...')" failure on PHP 8.4.
     */
    private const int LOG_ONLY_MASK =
        E_NOTICE | E_USER_NOTICE | E_DEPRECATED | E_USER_DEPRECATED;

    public function convert(
        int $severity,
        string $message,
        string $file,
        int $line,
    ): bool {
        // Respect the @ error suppression operator.
        if (!(error_reporting() & $severity)) {
            return false;
        }

        if (($severity & self::LOG_ONLY_MASK) !== 0) {
            error_log(sprintf(
                'PHP notice/deprecation: %s in %s:%d',
                $message,
                $file,
                $line,
            ));
            return true;
        }

        throw new ErrorException($message, 0, $severity, $file, $line);
    }
}