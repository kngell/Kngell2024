<?php

declare(strict_types=1);

final class ExceptionHandler
{
    private const int MAX_DEPTH = 3;

    private bool $handling = false;
    private int $depth = 0;

    public function __construct(
        private readonly HttpStatusResolver $status,
        private readonly ErrorModeResolver $mode,
        private readonly ErrorToExceptionConverter $converter,
        private readonly DevErrorRenderer $dev,
        private readonly ProdErrorRenderer $prod,
        private readonly DualErrorRenderer $dual,
        private readonly ExceptionLogger $logger,
        private readonly ?ErrorAppRunner $appRunner,
    ) {
    }

    public function convertError(
        int $severity,
        string $message,
        string $file,
        int $line,
    ): bool {
        return $this->converter->convert(
            $severity,
            $message,
            $file,
            $line,
        );
    }

    public function reset(): void
    {
        $this->handling = false;
        $this->depth = 0;
    }

    public function markHandling(): void
    {
        $this->handling = true;
    }

    public function handle(Throwable $e): void
    {
        $this->depth++;
        if ($this->depth > self::MAX_DEPTH) {
            $this->lastResort($e);
            return;
        }

        $previous = $this->handling;
        $this->handling = true;

        try {
            $code = $this->status->resolve($e);

            // FIX: headers_sent() guard is preserved. On PHP 8.4
            // http_response_code() after header('HTTP/...') warns,
            // which converts to ErrorException. The guard prevents
            // the warning from ever being emitted in the first place.
            if (!headers_sent()) {
                http_response_code($code);
            }

            if ($this->mode->isDev()) {
                $this->renderDev($e, $code);
            } else {
                $this->renderProd($e, $code);
            }
        } catch (Throwable $handlerError) {
            $this->logger->logException($e);
            $this->logger->logHandlerFailure($handlerError);

            // FIX: a http_response_code warning is NOT a real handler
            // failure worth a dual page. It means "we couldn't set the
            // status, but we still want the real exception shown."
            // Log it, drop a comment in dev, return.
            if (str_contains($handlerError->getMessage(), 'http_response_code')) {
                if ($this->mode->isDev()) {
                    echo "\n<!-- ErrorHandling: status code could not be set: "
                        . htmlspecialchars($handlerError->getMessage())
                        . " -->\n";
                }
                return;
            }

            if ($this->mode->isDev()) {
                $this->dual->render($e, $handlerError);
            } else {
                while (ob_get_level() > 0) {
                    @ob_end_clean();
                }
                if (!headers_sent()) {
                    header('Content-Type: text/plain; charset=UTF-8', true, 500);
                }
                echo 'An unexpected server error occurred.';
            }
        } finally {
            $this->handling = $previous;
            $this->depth--;
        }
    }

    public function renderFromShutdown(Throwable $e, int $code): void
    {
        $previous = $this->handling;
        $this->handling = true;
        try {
            if (!headers_sent()) {
                $phrase = match ($code) {
                    400 => 'Bad Request', 401 => 'Unauthorized',
                    403 => 'Forbidden',   404 => 'Not Found',
                    500 => 'Internal Server Error',
                    default => 'Error',
                };
                @header("HTTP/1.1 {$code} {$phrase}", true, $code);
            }

            if ($this->mode->isDev()) {
                $this->dev->render($e, $code);
            } else {
                @error_log('Production fatal: ' . $e->getMessage());
                $this->prod->render($e, $code);
            }
        } finally {
            $this->handling = $previous;
        }
    }

    private function renderDev(Throwable $e, int $code): void
    {
        if ($this->depth === 1
            && $this->appRunner !== null
            && $this->appRunner->run($e, $code)
        ) {
            return;
        }
        $this->dev->render($e, $code);
    }

    private function renderProd(Throwable $e, int $code): void
    {
        $this->logger->logException($e);

        if ($this->appRunner !== null && $this->appRunner->runProd($e, $code)) {
            return;
        }
        $this->prod->render($e, $code);
    }

    private function lastResort(Throwable $e): void
    {
        try {
            error_log(sprintf(
                '[CRITICAL] Recursive exception handling detected (depth %d): %s in %s:%d',
                $this->depth,
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
            ));
        } catch (Throwable) {
            // nothing we can do
        }

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, 'Critical error: ' . $e->getMessage() . "\n");
            return;
        }

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
        }
        echo "A critical server error occurred.\n";
    }

    public static function createMinimal(): self
    {
        $source = new SourceCodeReader();
        $traces = new StackTraceBuilder($source);
        $styles = new ErrorPageStyles();
        $logger = new ExceptionLogger();

        return new self(
            new HttpStatusResolver(new ErrorRouteResolver()),
            new ErrorModeResolver(),
            new ErrorToExceptionConverter(),
            new DevErrorRenderer($traces, $source, $styles),
            new ProdErrorRenderer($styles, $logger),
            new DualErrorRenderer($styles),
            $logger,
            null,
        );
    }
}