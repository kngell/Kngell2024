<?php

declare(strict_types=1);

final class ExceptionLogger
{
    private ?string $logFile = null;

    public function useFile(string $path): void
    {
        $this->logFile = $path;
        @ini_set('log_errors', 'On');
        @ini_set('error_log', $path);
    }

    public function logException(Throwable $e): void
    {
        error_log($this->format($e));
    }

    public function logHandlerFailure(Throwable $e): void
    {
        error_log('Error handler failure: ' . $this->format($e));
    }

    private function format(Throwable $e): string
    {
        return sprintf(
            "[%s] %s: %s in %s on line %d\nStack trace:\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString(),
            str_repeat('-', 80),
        );
    }
}