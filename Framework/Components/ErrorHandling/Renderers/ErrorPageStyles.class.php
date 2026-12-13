<?php

declare(strict_types=1);

final class ErrorPageStyles
{
    public function __toString(): string
    {
        return <<<'CSS'
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI",
                             Roboto, monospace;
                background: #1a1a2e; color: #e0e0e0; padding: 20px;
            }
            .error-container { max-width: 1200px; margin: 0 auto; }
            .error-header {
                background: #e74c3c; color: white; padding: 20px 30px;
                border-radius: 8px 8px 0 0; display: flex;
                justify-content: space-between; align-items: center;
            }
            .error-header h1 { font-size: 1.4em; }
            .error-code { font-size: 2em; font-weight: bold; opacity: 0.8; }
            .error-message {
                background: #16213e; padding: 20px 30px;
                border-bottom: 1px solid #0f3460;
            }
            .error-location { color: #888; font-size: 0.9em; margin-top: 8px; }
            .source-code, .stack-trace, .container-context,
            .previous-exception {
                background: #16213e; padding: 20px 30px;
                border-bottom: 1px solid #0f3460;
            }
            h2 { color: #e94560; margin-bottom: 15px; font-size: 1.1em; }
            pre {
                background: #0a0a1a; padding: 15px; border-radius: 4px;
                overflow-x: auto; font-size: 0.85em; line-height: 1.6;
            }
            .prev-item {
                padding: 10px; border-left: 3px solid #e94560;
                margin-bottom: 10px; padding-left: 15px;
            }
            ol { padding-left: 20px; }
            ol li { padding: 4px 0; }
        CSS;
    }
}