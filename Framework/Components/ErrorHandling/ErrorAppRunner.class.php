<?php

declare(strict_types=1);

final class ErrorAppRunner
{
    public function __construct(
        private readonly App $app,
        private readonly SourceCodeReader $source,
        private readonly StackTraceBuilder $traces,
    ) {
    }

    public function run(Throwable $e, int $code): bool
    {
        try {
            if (!method_exists($this->app, 'isFullyBooted')
                || !$this->app->isFullyBooted()
            ) {
                return false;
            }

            [$src, $snippet] = $this->source->snippet(
                $e->getFile(),
                $e->getLine(),
            );

            $this->app->runError('/_dev_error', [
                'exception' => $e,
                'snippet' => $snippet,
                'srcCode' => $src,
                'stacktrace' => $this->traces->build($e),
                'code' => $code,
            ]);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function runProd(Throwable $e, int $code): bool
    {
        try {
            if (!method_exists($this->app, 'isFullyBooted')
                || !$this->app->isFullyBooted()
            ) {
                return false;
            }

            $route = match (true) {
                $e instanceof PageNotFoundException => '/_404_error',
                $code >= 400 && $code < 500 => '/_client_error',
                default => '/_500_error',
            };

            $this->app->runError($route);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}