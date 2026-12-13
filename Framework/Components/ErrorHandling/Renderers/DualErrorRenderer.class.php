<?php

declare(strict_types=1);

final class DualErrorRenderer
{
    public function __construct(
        private readonly ErrorPageStyles $styles,
    ) {
    }

    public function render(Throwable $original, Throwable $handlerError): void
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=UTF-8', true, 500);
        }

        echo '<!DOCTYPE html><html><head><title>Fatal Error</title>';
        echo '<style>' . $this->styles . '</style>';
        echo '</head><body>';
        echo '<div class="error-container">';

        echo '<div class="error-header" style="background:#c00">';
        echo '<h1>Error Handler Failed</h1>';
        echo '</div>';

        echo '<div class="error-message">';
        echo '<h2>Error During Error Handling:</h2>';
        echo '<p><strong>' . htmlspecialchars($handlerError::class)
            . '</strong>: '
            . htmlspecialchars($handlerError->getMessage()) . '</p>';
        echo '<p class="error-location">'
            . htmlspecialchars($handlerError->getFile())
            . ':' . $handlerError->getLine() . '</p>';
        echo '<pre>'
            . htmlspecialchars($handlerError->getTraceAsString())
            . '</pre>';
        echo '</div>';

        echo '<div class="error-message">';
        echo '<h2>Original Exception:</h2>';
        echo '<p><strong>' . htmlspecialchars($original::class)
            . '</strong>: '
            . htmlspecialchars($original->getMessage()) . '</p>';
        echo '<p class="error-location">'
            . htmlspecialchars($original->getFile())
            . ':' . $original->getLine() . '</p>';
        echo '<pre>'
            . htmlspecialchars($original->getTraceAsString())
            . '</pre>';
        echo '</div>';

        echo '</div></body></html>';
    }
}