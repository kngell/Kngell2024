<?php

declare(strict_types=1);

class AdminGroupMiddleware extends AbstractMiddleware implements MiddlewareInterface
{
    public function __construct(
    ) {
    }

    public function process(Request $request, RequestHandlerInterface $next): Response|string
    {
        return $next->handle($request);
    }
}
