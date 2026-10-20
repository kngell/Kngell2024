<?php

declare(strict_types=1);

use Ramsey\Collection\Exception\InvalidPropertyOrMethod;

final class RouteMatcher
{
    private string $controllerSuffix = 'Controller';

    public function __construct(
        private RouteMatchingService $matchingService,
        private ParameterAliasRegistry $aliasses,
    ) {
    }

    public function match(Request $request, string $internalUrl): RouteInfo|null
    {
        try {
            $routePath = $this->normalizeUrl($request, $internalUrl);
            $routes = $this->matchingService->getRoutes();
            $routeInfo = $this->matchingService->findRouteForPath($routePath, $routes);
            // dd($routeInfo);
            if (!$routeInfo) {
                return null;
            }

            $route = $routeInfo['route'];
            $matches = $routeInfo['matches'];

            // Check HTTP method
            if (method_exists($route, 'matchesMethod') && !$route->matchesMethod($request->getMethod())) {
                return null;
            }

            return $this->buildRouteInfo($route, $matches, $request);
        } catch (Exception $e) {
            return null;
        }
    }

    private function buildRouteInfo(Route $route, array $matches, Request $request): RouteInfo
    {
        $routeParams = array_diff_key($matches, array_flip(['controller', 'method', 'action']));

        $controller = $this->controller($route->controller, $matches);
        $method = $this->method($controller, $route->method, $matches);

        // First try to get from method attributes
        $responseBody = $this->extractResponseBodyAttribute($method);
        $responseStatus = $this->extractResponseStatusAttribute($method);

        // If not found, try from route object
        if ($responseBody === null && $route->responseBody !== null) {
            $responseBody = $route->responseBody;
        }

        if ($responseStatus === null && $route->responseStatus !== null) {
            $responseStatus = $route->responseStatus;
        }

        // Finally, try from matches (backward compatibility)
        if ($responseBody === null) {
            $responseBody = $this->responseBodyFromConfig($matches);
        }
        if ($responseStatus === null) {
            $responseStatus = $this->responseStatusFromConfig($matches);
        }

        $routeInfo = (new RouteInfosBuilder())
            ->withController($controller)
            ->withMethod($method)
            ->withArguments($this->getRouteArguments($method->getParameters()))
            ->withRoutePattern($this->getPatternFromroutePath($route->path))
            ->withPath($this->stripPath($route->path))
            ->withHttpMethod($request->getMethod())
            ->withResponseBody($responseBody)
            ->withResponseStatus($responseStatus)
            ->withRouteParams($routeParams)
            ->withMiddleware($route->middleware ?? [])
            ->build();

        $request->setRouteInfo($routeInfo);
        return $routeInfo;
    }

    private function extractResponseBodyAttribute(ReflectionMethod $method): ResponseBody|null
    {
        $attributes = $method->getAttributes(ResponseBody::class);

        if (!empty($attributes)) {
            return $attributes[0]->newInstance();
        }

        return null;
    }

    private function extractResponseStatusAttribute(ReflectionMethod $method): ResponseStatus|null
    {
        $attributes = $method->getAttributes(ResponseStatus::class);

        if (!empty($attributes)) {
            return $attributes[0]->newInstance();
        }

        return null;
    }

    private function responseBodyFromConfig(array $matches): ResponseBody|null
    {
        foreach ($matches as $key => $value) {
            if (strtolower($key) === 'responsebody' && isset($value['type'])) {
                $type = strtoupper($value['type']);
                $produces = $value['produces'];
                return new ResponseBody(ResponseBodyType::from($type), $produces);
            }
        }
        return null;
    }

    private function responseStatusFromConfig(array $matches): ?ResponseStatus
    {
        foreach ($matches as $key => $value) {
            if (strtolower($key) === 'responsestatus' && isset($value['HttpStatusCode'])) {
                $statusCode = (int) $value;
                return new ResponseStatus(HttpStatusCode::from($statusCode));
            }
        }
        return null;
    }

    /**
     * @param ReflectionParameter[] $parameters
     *
     * @return RouteArguments[]
     */
    private function getRouteArguments(array $parameters): array
    {
        $args = [];
        foreach ($parameters as $parameter) {
            $args[] = new RouteArguments($parameter, $this->aliasses);
        }
        return $args;
    }

    private function normalizeUrl(Request $request, string $url): string
    {
        $url = !empty($url) ? $url : $request->getRequestedUri();
        $url = parse_url($url, PHP_URL_PATH);
        if ($url === false) {
            throw new UnexpectedValueException("Malformed url '{$request->getServer()->get('request_uri')}'");
        }
        return trim(urldecode($url), '/');
    }

    private function getPatternFromroutePath(string $route): string
    {
        $route = trim($route, '/');
        $segments = explode('/', $route);

        $segments = array_map(function (string $segment): string {
            if (str_contains($segment, '{')) {
                $placeholders = [];
                $idx = 0;
                $temp = preg_replace_callback('/\{([a-zA-Z][a-zA-Z0-9_]*)(?::([^}]+))?\}/', function ($m) use (&$placeholders, &$idx) {
                    $name = $m[1];
                    $pattern = $m[2] ?? '[^/]+';
                    $token = "___PH_{$idx}___";
                    $placeholders[$token] = '(?<' . $name . '>' . $pattern . ')';
                    $idx++;
                    return $token;
                }, $segment);
                $quoted = preg_quote($temp, '#');
                foreach ($placeholders as $token => $regex) {
                    $quoted = str_replace(preg_quote($token, '#'), $regex, $quoted);
                }
                return $quoted;
            }
            return preg_quote($segment, '#');
        }, $segments);

        return '#^' . implode('/', $segments) . '$#iu';
    }

    private function controller(?string $controller, array $matches): string
    {
        $controller = StringUtils::studlyCaps(
            $controller ?? ($matches['controller'] ?? ''),
        ) . $this->controllerSuffix;

        if (class_exists($controller)) {
            return $controller;
        }

        throw new PageNotFoundException("Page $controller not Found");
    }
    // private function controller(?string $controller, array $matches): string
    // {
    //     $controller = StringUtils::studlyCaps($controller ?? $matches['controller']) . $this->controllerSuffix;
    //     if (class_exists($controller)) {
    //         return $controller;
    //     }
    //     throw new PageNotFoundException("Page $controller not Found");
    // }

    private function method(string $controller, ?string $method, array $matches): ReflectionMethod
    {
        $methodName = $method ?? ($matches['method'] ?? null);

        if ($methodName === null) {
            throw new InvalidPropertyOrMethod("No method specified for controller $controller");
        }

        $methodName = StringUtils::snakeCaseToCamelCase($methodName);
        if (method_exists($controller, $methodName)) {
            return new ReflectionMethod($controller, $methodName);
        }
        throw new InvalidPropertyOrMethod("The Method $methodName does not exist");
    }

    /**
     * @param string $path
     *
     * @return PathElement[]
     */
    private function stripPath(string $path): array
    {
        $pathElements = [];
        $pathSegments = explode(DS, $path);

        foreach ($pathSegments as $part) {
            if ($part === '' || $part === '/') {
                continue;
            }

            // Extract all inline placeholders like {entity}-confirm-deletion
            if (str_contains($part, '{') && preg_match_all('/\{([a-zA-Z][a-zA-Z0-9_]*)(?::[^}]+)?\}/', $part, $m)) {
                foreach ($m[1] as $paramName) {
                    if ($paramName === 'controller' || $paramName === 'method' || $paramName === 'action') {
                        continue;
                    }
                    $pathElements[] = (new PathElementBuilder())
                        ->withType(PathElementType::VARIABLE)
                        ->withValue($paramName)
                        ->build();
                }
                // For segments with inline placeholders, the static suffix is not a separate path element
                // Skip adding NORMAL element to avoid double-counting.
                // If segment is purely variable, continue already handled.
                if (trim(preg_replace('/\{[^}]+\}/', '', $part)) === '') {
                    continue;
                }
                // If there is static text alongside variable, we still skip NORMAL addition
                // because validation only cares about variable params.
                continue;
            }

            // Check if this part is a variable parameter (whole segment)
            if (preg_match('/^\{([a-zA-Z][a-zA-Z0-9]*)(?::[^}]+)?\}$/', $part, $matches)) {
                $paramName = $matches[1];

                // Skip ONLY the routing parameters (controller and method)
                if ($paramName === 'controller' || $paramName === 'method' || $paramName === 'action') {
                    continue; // Don't add to PathElements
                }

                // Add other parameters as VARIABLE type
                $pathElements[] = (new PathElementBuilder())
                    ->withType(PathElementType::VARIABLE)
                    ->withValue($paramName)
                    ->build();
            } else {
                // Add static segments as NORMAL type
                $pathElements[] = (new PathElementBuilder())
                    ->withType(PathElementType::NORMAL)
                    ->withValue($part)
                    ->build();
            }
        }

        return $pathElements;
    }
    // private function stripPath(string $path): array
    // {
    //     $pathElements = [];
    //     foreach (explode(DS, $path) as $part) {
    //         if ($part !== '' && !str_contains($part, 'controller') && !str_contains($part, 'method')) {
    //             $builder = new PathElementBuilder();
    //             if (str_starts_with($part, '{') && str_ends_with($part, '}')) {
    //                 $part = rtrim(strtok($part, '\\'), ':') . '}';
    //                 $builder->withType(PathElementType::VARIABLE)
    //                     ->withValue(ltrim(rtrim($part, '}'), '{'));
    //             } else {
    //                 $builder->withType(PathElementType::NORMAL)
    //                     ->withValue($part);
    //             }

    //             $pathElements[] = $builder->build();
    //         }
    //     }
    //     return $pathElements;
    // }
}