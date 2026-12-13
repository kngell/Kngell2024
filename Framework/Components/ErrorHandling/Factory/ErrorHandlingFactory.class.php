<?php

declare(strict_types=1);

final class ErrorHandlingFactory
{
    public static function create(?App $app): ExceptionHandler
    {
        $source = new SourceCodeReader();
        $traces = new StackTraceBuilder($source);
        $styles = new ErrorPageStyles();
        $logger = new ExceptionLogger();

        if (defined('LOG_DIR')) {
            $logger->useFile(LOG_DIR . '/error-' . date('Y-m-d') . '.log');
        }

        $appRunner = $app !== null
            ? new ErrorAppRunner($app, $source, $traces)
            : null;

        return new ExceptionHandler(
            new HttpStatusResolver(new ErrorRouteResolver()),
            new ErrorModeResolver(),
            new ErrorToExceptionConverter(),
            new DevErrorRenderer($traces, $source, $styles),
            new ProdErrorRenderer($styles, $logger),
            new DualErrorRenderer($styles),
            $logger,
            $appRunner,
        );
    }
}