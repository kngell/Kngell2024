<?php

declare(strict_types=1);

class ControllerRequest implements RequestHandlerInterface
{
    private const array ERRORS_URL = ['/_404_error', '/_500_error', '/_dev_error'];

    public function __construct(
        private RouteInfo $route,
        private Controller $controller,
        private array $arguments,
        private string $url,
    ) {
    }

    public function handle(Request $request): string|Response
    {
        try {
            $this->controller->before();
            $result = in_array($this->url, self::ERRORS_URL, true)
                ? $this->route->getMethod()->invoke($this->controller, $this->arguments)
                : $this->route->getMethod()->invoke($this->controller, ...$this->arguments);
        } finally {
            $this->controller->after();
        }

        return $result;
    }
}