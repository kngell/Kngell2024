<?php

declare(strict_types=1);

final class ProdErrorRenderer implements ErrorRendererInterface
{
    public function __construct(
        private readonly ErrorPageStyles $styles,
        private readonly ExceptionLogger $logger,
    ) {
    }

    public function render(Throwable $e, int $code): void
    {
        // Logging is the orchestrator's job (it already logged). Just
        // render the generic page here.
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=UTF-8', true, $code);
        }

        echo '<!DOCTYPE html><html><head><title>Error</title></head>';
        echo '<body style="font-family:sans-serif;text-align:center;padding:50px">';
        echo '<h1>' . $code . '</h1>';
        echo '<p>An unexpected error occurred. Please try again later.</p>';
        echo '</body></html>';
    }
}