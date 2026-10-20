<?php

declare(strict_types=1);

final readonly class Request
{
    protected HeaderMap $headers;
    protected QueryHttpMap $query;
    protected CustomHttpMap $post;
    protected CustomHttpMap $server;
    protected CookiesMap $cookies;
    protected FileUploadMap $files;
    protected HttpMethod $method;
    protected string $protocol;
    protected string $requestedUri;
    protected float $requestStartTime;
    protected string|null $rawContent;
    private ?RouteInfo $routeInfo;
    private ?array $parsedJsonData;

    public function __construct(SuperGlobalsInterface $superGlobals)
    {
        $this->server = new CustomHttpMap($superGlobals->server());
        $this->query = new QueryHttpMap($superGlobals->get());
        $this->post = new CustomHttpMap($superGlobals->post());
        $this->cookies = CookiesMap::createFromCookieGlobals($superGlobals->cookies());
        $this->headers = HeaderMap::createFromServerGlobals($superGlobals->server());
        $this->files = new FileUploadMap($superGlobals->files());
        $this->requestStartTime = (float) $this->server->get('request_time_float') ?? 0;

        $requestMethod = $this->server->get('request_method');

        if ($requestMethod === false || !is_string($requestMethod)) {
            $requestMethod = 'GET';
        }

        $this->method = HttpMethod::fromString($requestMethod);
        $this->protocol = strtolower($this->server->get('server_protocol') ?? 'HTTP/1.1');
        $this->requestedUri = $superGlobals->server('request_uri') ?? '/';

        $rawContent = file_get_contents('php://input');
        $this->rawContent = $rawContent !== false && !StringUtils::isBlank($rawContent) ? $rawContent : null;

        // Parse JSON if raw content looks like JSON
        if ($this->rawContent) {
            $trimmed = trim($this->rawContent);
            if ((str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')) &&
                (str_ends_with($trimmed, '}') || str_ends_with($trimmed, ']'))) {
                $this->parsedJsonData = json_decode($this->rawContent, true);
            }
        }

        $superGlobals->emptyGlobals();
    }

    // ─── Body Detection ─────────────────────────────────────────

    public function hasBody(): bool
    {
        return !$this->post->isEmpty() || !StringUtils::isBlank($this->rawContent);
    }

    public function hasFormDataBody(): bool
    {
        if (!$this->hasBody() || !$this->headers->has(HeaderMap::CONTENT_TYPE_HEADER)) {
            return false;
        }
        $contentType = strtolower($this->headers->getContentType());
        return str_starts_with($contentType, 'multipart/form-data');
    }

    public function hasJsonBody(): bool
    {
        if ($this->parsedJsonData !== null && is_array($this->parsedJsonData)) {
            return true;
        }

        if (!$this->hasBody()) {
            return false;
        }

        if ($this->headers->has(HeaderMap::CONTENT_TYPE_HEADER)) {
            $contentType = strtolower($this->headers->getContentType());
            if (str_starts_with($contentType, 'application/json') ||
                str_ends_with($contentType, '+json')) {
                return true;
            }
        }

        return $this->isJsonString($this->rawContent);
    }

    public function hasFormUrlEncodedBody(): bool
    {
        if (!$this->hasBody() || !$this->headers->has(HeaderMap::CONTENT_TYPE_HEADER)) {
            return false;
        }
        $contentType = strtolower($this->headers->getContentType());
        return str_starts_with($contentType, 'application/x-www-form-urlencoded');
    }

    // ─── Getters ──────────────────────────────────────────────

    public function getHeaders(): HeaderMap
    {
        return $this->headers;
    }

    public function getQuery(): QueryHttpMap
    {
        return $this->query;
    }

    public function getPost(): CustomHttpMap
    {
        return $this->post;
    }

    public function getServer(): CustomHttpMap
    {
        return $this->server;
    }

    public function getCookies(): CookiesMap
    {
        return $this->cookies;
    }

    public function getFiles(): FileUploadMap
    {
        return $this->files;
    }

    public function getMethod(): HttpMethod
    {
        return $this->method;
    }

    public function getProtocol(): string
    {
        return $this->protocol;
    }

    public function getRequestedUri(): string
    {
        return $this->requestedUri;
    }

    public function getPathFromUri(): string
    {
        $parts = parse_url($this->getRequestedUri());
        return $parts['path'] ?? '/';
    }

    public function getRequestStartTime(): float
    {
        return $this->requestStartTime;
    }

    public function getRawContent(): ?string
    {
        return $this->rawContent;
    }

    public function getJsonData(): ?array
    {
        return $this->parsedJsonData;
    }

    // ─── HTTP Method Checks ────────────────────────────────────

    public function isGet(): bool
    {
        return $this->getMethod() === HttpMethod::GET;
    }

    public function isPost(): bool
    {
        return $this->getMethod() === HttpMethod::POST;
    }

    // ─── Data Access ──────────────────────────────────────────

    public function get(string $key, mixed $default = null): mixed
    {
        // 1. POST data
        if ($this->post->has($key)) {
            return $this->post->get($key);
        }

        // 2. GET/Query data
        if ($this->query->has($key)) {
            return $this->query->get($key);
        }

        // 3. Cookies
        if ($this->cookies->has($key)) {
            return $this->cookies->get($key);
        }

        // 4. Headers
        $ucfirstKey = ucfirst(strtolower($key));
        if ($this->headers->has($ucfirstKey)) {
            return $this->headers->get($ucfirstKey);
        }
        if ($this->headers->has($key)) {
            return $this->headers->get($key);
        }
        // 5. Server Environment
        if ($this->server->has($key)) {
            return $this->server->get($key);
        }

        $upperKey = strtoupper($key);
        if ($this->server->has($upperKey)) {
            return $this->server->get($upperKey);
        }

        // 6. JSON data
        if (isset($this->parsedJsonData) && $this->parsedJsonData !== null && is_array($this->parsedJsonData)) {
            if (array_key_exists($key, $this->parsedJsonData)) {
                return $this->parsedJsonData[$key];
            }
        }

        return $default;
    }

    public function all(): array
    {
        $postData = $this->post->getAll();
        if (!empty($postData)) {
            return $postData;
        }

        if (isset($this->parsedJsonData) && $this->parsedJsonData !== null && is_array($this->parsedJsonData)) {
            return $this->parsedJsonData;
        }

        $params = $this->query->getAll();
        if (!empty($params)) {
            return $params;
        }

        return [];
    }

    public function has(string $key): bool
    {
        if ($this->post->has($key)) {
            return true;
        }
        if ($this->query->has($key)) {
            return true;
        }
        if ($this->cookies->has($key)) {
            return true;
        }

        if ($this->parsedJsonData !== null && is_array($this->parsedJsonData)) {
            if (array_key_exists($key, $this->parsedJsonData)) {
                return true;
            }
        }

        return false;
    }

    // ─── Client Info ──────────────────────────────────────────

    public function getClientIp(): string
    {
        $possibleHeaders = [
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'HTTP_CLIENT_IP',
            'REMOTE_ADDR',
        ];

        foreach ($possibleHeaders as $header) {
            $ip = $this->server->get($header);
            if ($ip && filter_var($ip, FILTER_VALIDATE_IP)) {
                if ($header === 'HTTP_X_FORWARDED_FOR' && str_contains($ip, ',')) {
                    $ips = explode(',', $ip);
                    return trim($ips[0]);
                }
                return $ip;
            }
        }

        return '127.0.0.1';
    }

    public function getUserAgent(): string
    {
        $userAgent = $this->headers->get('User-Agent');

        if ($userAgent === null || $userAgent === '') {
            return '';
        }

        return $userAgent;
    }
    // ─── Webpack Dev Server ────────────────────────────────────

    /**
     * Check if the request is coming from Webpack Dev Server.
     */
    public function isFromWebpackDevServer(): bool
    {
        $origin = $this->headers->get('Origin');
        $host = $this->headers->get('Host');
        $devHosts = ['localhost', '127.0.0.1', 'localhost:3003', '127.0.0.1:3003'];
        foreach ($devHosts as $devHost) {
            if (($origin && str_contains($origin, $devHost)) || ($host && str_contains($host, $devHost))) {
                return true;
            }
        }
        return false;
    }

    // ─── Region / Language ─────────────────────────────────────

    public function hasRegionParameter(): bool
    {
        return $this->getQuery()->has('region') || $this->getPost()->has('region');
    }

    public function getPreferredLanguage(): string
    {
        if (!$this->headers->has('Accept-Language')) {
            return 'en';
        }

        $acceptLanguage = $this->headers->get('Accept-Language');
        $locales = explode(',', (string) $acceptLanguage);
        $primaryLocale = trim($locales[0]);

        if (str_contains($primaryLocale, '-')) {
            return strtolower(explode('-', $primaryLocale)[0]);
        }

        return strtolower($primaryLocale);
    }

    public function getRegion(): ?string
    {
        $region = $this->getQuery()->get('region') ?? $this->getPost()->get('region');
        if ($region && is_string($region)) {
            return strtoupper(trim($region));
        }

        $regionFromLanguage = $this->getRegionFromAcceptLanguage();
        if ($regionFromLanguage) {
            return $regionFromLanguage;
        }

        $regionFromHeader = $this->headers->get('X-Region');
        if ($regionFromHeader && is_string($regionFromHeader)) {
            return strtoupper(trim($regionFromHeader));
        }

        return null;
    }

    // ─── AJAX Detection ────────────────────────────────────────

    public function isAjax(): bool
    {
        $xRequestedWith = $this->headers->get('X-Requested-With');
        if ($xRequestedWith && strtolower($xRequestedWith) === 'xmlhttprequest') {
            return true;
        }

        $accept = $this->headers->get('Accept');
        if ($accept && str_contains(strtolower($accept), 'application/json')) {
            return true;
        }

        $secFetchMode = $this->headers->get('Sec-Fetch-Mode');
        if ($secFetchMode === 'cors' || $secFetchMode === 'same-origin') {
            return true;
        }

        $contentType = $this->headers->get('Content-Type');
        if ($contentType && str_contains(strtolower($contentType), 'application/json')) {
            return true;
        }

        if ($this->headers->has('X-Requested-With') || $this->headers->has('X-Ajax-Request')) {
            return true;
        }

        if ($this->headers->get('X-PJAX') || $this->headers->get('X-PJAX-Container')) {
            return true;
        }

        return false;
    }

    public function isXmlHttpRequest(): bool
    {
        return $this->isAjax();
    }

    // ─── Route Info ────────────────────────────────────────────

    public function getRouteInfo(): ?RouteInfo
    {
        return $this->routeInfo;
    }

    public function setRouteInfo(?RouteInfo $routeInfo): Request
    {
        $this->routeInfo = $routeInfo;
        return $this;
    }

    // ─── Private Helpers ──────────────────────────────────────

    private function isJsonString(?string $string): bool
    {
        if (empty($string)) {
            return false;
        }

        $trimmed = trim($string);
        if (!str_starts_with($trimmed, '{') && !str_starts_with($trimmed, '[')) {
            return false;
        }
        if (!str_ends_with($trimmed, '}') && !str_ends_with($trimmed, ']')) {
            return false;
        }

        json_decode($trimmed);
        return json_last_error() === JSON_ERROR_NONE;
    }

    private function getRegionFromAcceptLanguage(): ?string
    {
        if (!$this->headers->has('Accept-Language')) {
            return null;
        }

        $acceptLanguage = $this->headers->get('Accept-Language');
        if (empty($acceptLanguage)) {
            return null;
        }

        $locales = explode(',', (string) $acceptLanguage);
        $primaryLocale = trim($locales[0]);

        if (str_contains($primaryLocale, '-')) {
            $parts = explode('-', $primaryLocale);
            if (isset($parts[1]) && strlen($parts[1]) === 2) {
                return strtoupper($parts[1]);
            }
        }

        return null;
    }
}