<?php

declare(strict_types=1);

final class StackTraceBuilder
{
    public function __construct(
        private readonly SourceCodeReader $source,
    ) {
    }

    /**
     * @return list<array{file: string, line: int, code: string}>
     */
    public function build(Throwable $e): array
    {
        $trace = [[
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'code' => $this->source->lines(
                $e->getFile(),
                $e->getLine(),
                'error-line',
            ),
        ]];

        foreach ($e->getTrace() as $item) {
            if (($item['class'] ?? null) === ExceptionHandler::class) {
                continue;
            }
            if (!isset($item['file'])) {
                continue;
            }
            $trace[] = [
                'file' => $item['file'],
                'line' => $item['line'] ?? 0,
                'code' => $this->source->lines(
                    $item['file'],
                    $item['line'] ?? 0,
                    'switch-line',
                ),
            ];
        }

        return $trace;
    }
}