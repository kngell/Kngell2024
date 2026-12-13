<?php

declare(strict_types=1);

final class HttpStatusResolver
{
    public function __construct(
        private readonly ErrorRouteResolver $routes,
    ) {
    }

    public function resolve(Throwable $e): int
    {
        if ($e instanceof PageNotFoundException) {
            return 404;
        }

        $code = $e->getCode();
        if (is_int($code) && $code >= 100 && $code <= 599) {
            return $code;
        }

        return match (true) {
            $e instanceof InvalidArgumentException => 400,
            $e instanceof ContainerException,
            $e instanceof LogicException,
            $e instanceof RuntimeException => 500,
            default => 500,
        };
    }

    public function routeFor(Throwable $e, int $code): string
    {
        return $this->routes->resolve($e, $code);
    }
}