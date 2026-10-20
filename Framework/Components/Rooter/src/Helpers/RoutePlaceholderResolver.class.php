<?php

declare(strict_types=1);

final class RoutePlaceholderResolver
{
    /**
     * Resolve {placeholder} tokens in a string using matched route params.
     * Unknown placeholders are left as-is (so we can fail loudly downstream).
     */
    public function resolveString(?string $value, array $matches): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return preg_replace_callback(
            '/\{([a-zA-Z][a-zA-Z0-9_]*)(?::[^}]*)?\}/',
            static fn (array $m): string => (string) ($matches[$m[1]] ?? $m[0]),
            $value,
        );
    }

    /**
     * Resolve the full match result in ONE place.
     *
     * @param array{
     *     controller: ?string,
     *     action: ?string,
     *     route: Route,
     *     matches: array<string,string>
     * } $routeInfo
     *
     * @return array{
     *     controller: ?string,
     *     action: ?string,
     *     route: Route,
     *     matches: array<string,string>
     * }
     */
    public function resolveRouteInfo(array $routeInfo): array
    {
        $matches = $routeInfo['matches'] ?? [];
        $route = $routeInfo['route'] ?? null;

        if (!$route instanceof Route) {
            return $routeInfo;
        }

        // Resolve the handler identifiers
        $controller = $this->resolveString($routeInfo['controller'] ?? $route->controller, $matches);
        $action = $this->resolveString($routeInfo['action'] ?? $route->method, $matches);

        // Rebuild the Route with resolved controller/method.
        // NOTE: path is intentionally left as the pattern (it's a pattern, not a URL).
        $resolvedRoute = $route
            ->withController($controller)
            ->withMethod($action);

        return [
            'controller' => $controller,
            'action' => $action,
            'route' => $resolvedRoute,
            'matches' => $matches,
        ];
    }
}