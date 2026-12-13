<?php

declare(strict_types=1);

final class ErrorRouteResolver
{
    public function resolve(Throwable $e, int $code): string
    {
        if ($e instanceof PageNotFoundException) {
            return '/_404_error';
        }
        return ($code >= 400 && $code < 500)
            ? '/_client_error'
            : '/_500_error';
    }
}