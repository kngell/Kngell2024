<?php

declare(strict_types=1);

final class ErrorHandling
{
    private const int FATAL_MASK =
        E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR;

    private static ?self $instance = null;
    private static bool $shutdownRegistered = false;

    public function __construct(
        public readonly ExceptionHandler $handler,
    ) {
        self::$instance = $this;

        if (!self::$shutdownRegistered) {
            self::$shutdownRegistered = true;
            self::registerShutdownHandler();
        }
    }

    public static function errorHandle(
        int $severity,
        string $message,
        string $file,
        int $line,
    ): bool {
        return self::instance()->handler->convertError(
            $severity,
            $message,
            $file,
            $line,
        );
    }

    public static function exceptionHandle(Throwable $exception): void
    {
        self::instance()->handler->handle($exception);
    }

    public static function reset(): void
    {
        self::instance()->handler->reset();
    }

    private static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self(ExceptionHandler::createMinimal());
        }
        return self::$instance;
    }

    private static function registerShutdownHandler(): void
    {
        register_shutdown_function(static function (): void {
            $error = error_get_last();
            if ($error === null) {
                return;
            }
            if (($error['type'] & self::FATAL_MASK) === 0) {
                return;
            }

            // CRITICAL: mark handling BEFORE anything can emit a warning.
            // Otherwise error_log() below can trigger errorHandle() which
            // throws into the shutdown function and aborts it.
            self::instance()->handler->markHandling();

            $synthetic = new ErrorException(
                $error['message'],
                0,
                $error['type'],
                $error['file'],
                $error['line'],
            );

            while (ob_get_level() > 0) {
                @ob_end_flush();
            }

            try {
                self::instance()->handler->renderFromShutdown($synthetic, 500);
                return;
            } catch (Throwable $inner) {
                // Suppress — error_log() here can also throw.
                @error_log(sprintf(
                    '[ErrorHandling] renderFromShutdown failed: %s; original: %s in %s:%d',
                    $inner->getMessage(),
                    $error['message'],
                    $error['file'],
                    $error['line'],
                ));
            }

            // Fallback — must never throw. @-suppress error_log in case.
            if (!headers_sent()) {
                @http_response_code(500);
                @header('Content-Type: text/plain; charset=UTF-8');
            }

            echo "\n=== FATAL (renderer failed) ===\n";
            echo 'type:    ' . $error['type'] . "\n";
            echo 'message: ' . $error['message'] . "\n";
            echo 'file:    ' . $error['file'] . "\n";
            echo 'line:    ' . $error['line'] . "\n";
            echo "trace:\n" . $synthetic->getTraceAsString() . "\n";
        });
    }
}