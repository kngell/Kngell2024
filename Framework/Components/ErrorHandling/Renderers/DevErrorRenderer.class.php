<?php

declare(strict_types=1);

final class DevErrorRenderer implements ErrorRendererInterface
{
    public function __construct(
        private readonly StackTraceBuilder $traces,
        private readonly SourceCodeReader $source,
        private readonly ErrorPageStyles $styles,
    ) {
    }

    public function render(Throwable $e, int $code): void
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=UTF-8', true, $code);
        }

        // Build trace once — used both here and passed to ErrorAppRunner
        // in the orchestrator path; keeping it here is safe and cheap.
        $this->traces->build($e);

        [$srcCode] = $this->source->snippet($e->getFile(), $e->getLine());

        echo '<!DOCTYPE html><html lang="en"><head>';
        echo '<meta charset="UTF-8">';
        echo '<title>' . $code . ' - '
            . htmlspecialchars($e::class) . '</title>';
        echo '<style>' . $this->styles . '</style></head><body>';

        echo '<div class="error-container">';
        echo '<div class="error-header">';
        echo '<h1>' . htmlspecialchars($e::class) . '</h1>';
        echo '<span class="error-code">' . $code . '</span>';
        echo '</div>';

        echo '<div class="error-message">';
        echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<p class="error-location">';
        echo htmlspecialchars($e->getFile())
            . ':<strong>' . $e->getLine() . '</strong>';
        echo '</p>';
        echo '</div>';

        if ($srcCode !== '') {
            echo '<div class="source-code">';
            echo '<h2>Source Code</h2>';
            echo '<pre><code>' . htmlspecialchars($srcCode) . '</code></pre>';
            echo '</div>';
        }

        if ($e instanceof ContainerException) {
            echo '<div class="container-context">';
            echo '<h2>Container Resolution Stack</h2>';
            $stack = $e->getResolutionStack();
            if (!empty($stack)) {
                echo '<ol>';
                foreach ($stack as $item) {
                    echo '<li>' . htmlspecialchars($item) . '</li>';
                }
                echo '</ol>';
            }
            echo '</div>';
        }

        $prev = $e->getPrevious();
        if ($prev) {
            echo '<div class="previous-exception">';
            echo '<h2>Caused By</h2>';
            while ($prev) {
                echo '<div class="prev-item">';
                echo '<strong>' . htmlspecialchars($prev::class)
                    . '</strong>: '
                    . htmlspecialchars($prev->getMessage());
                echo '<br><small>'
                    . htmlspecialchars($prev->getFile())
                    . ':' . $prev->getLine()
                    . '</small>';
                echo '</div>';
                $prev = $prev->getPrevious();
            }
            echo '</div>';
        }

        echo '<div class="stack-trace">';
        echo '<h2>Stack Trace</h2>';
        echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
        echo '</div>';

        echo '</div></body></html>';
    }
}