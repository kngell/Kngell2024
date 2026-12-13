<?php

declare(strict_types=1);

class CsrfTokenMiddleware extends AbstractMiddleware implements MiddlewareInterface
{
    use AjaxResponseTrait;
    use HtmlPageCacheableTrait;
    use CacheInvalidationTrait;

    private const array STATE_CHANGING_METHODS = [
        HttpMethod::POST,
        HttpMethod::PUT,
        HttpMethod::PATCH,
        HttpMethod::DELETE,
    ];
    private const array CSRF_EXEMPT_PATHS = [
        '/api/webhook',
        '/api/callback',
        '/upload-cleanup/cleanup',
    ];

    public function __construct(
        private readonly TokenInterface $token,
        private readonly FlashInterface $flash,
        private FileUploadFactory $uploader,
        private FormDataHandlerService $formDataHandler,
        private NavigationHistoryService $navigationHistory,
        private HtmlCacheFactory $pageCacheFactory,
        private RouteMatchingService $routeMatchingService,
    ) {
    }

    public function process(Request $request, RequestHandlerInterface $next): Response|string
    {
        if ($this->requiresCsrfValidation($request)) {
            if (!$this->validateCsrfToken($request)) {
                return $this->handleCsrfFailure($request);
            }
        }

        return $next->handle($request);
    }

    private function handleCsrfFailure(Request $request): Response
    {
        $reason = $this->classifyFailure($request);

        // Get data from request (handles both POST and JSON)
        $data = $request->all();
        unset($data['csrfToken']);

        $formData = $this->formDataHandler->prepareForValidation($data);
        $webPaths = $this->formDataHandler->extractWebPathsFromForm($formData);

        $uploadService = $this->uploader->create($request, [], $webPaths);
        $uploadService->proceed(false, true);

        $allMediaPaths = $uploadService->getMediaPathsByField();

        $this->flash->addFormData(
            $request->getRequestedUri(),
            $formData,
            [],
            $allMediaPaths,
        );

        $referedUrl = $this->navigationHistory->getRedirectUrl();
        $routes = $this->routeMatchingService->getRoutes();
        $routeInfos = $this->routeMatchingService->findRouteForPath($referedUrl, $routes);

        if ($routeInfos) {
            $controller = ucfirst($routeInfos['controller']) . 'Controller';
            $method = $routeInfos['action'];

            $this->initializeHtmlCache($this->pageCacheFactory);
            $this->invalidateCache($controller, $method);
        }

        $message = $reason->defaultMessage();
        if ($message !== null) {
            $this->flash->add($message, MessageType::ERROR);
        }

        $redirectUrl = $this->navigationHistory->getIntendedUrl() ?? $referedUrl;

        if ($request->isAjax()) {
            return $this->respondError(
                isAjax: $request->isAjax(),
                message: $message ?? 'Security token mismatch. Please try again.',
                redirect: $redirectUrl,
                messageType: MessageType::ERROR,
                statusCode: HttpStatusCode::HTTP_PAGE_EXPIRED_LARAVEL_FRAMEWORK,
                extraData: [
                    'intended_route' => $request->getRequestedUri(),
                    'reason' => $reason->value,
                    'retryable' => $reason->isRetryable(),
                ],
            );
        }
        return new RedirectResponse($redirectUrl, HttpStatusCode::HTTP_FOUND);
    }

    private function requiresCsrfValidation(Request $request): bool
    {
        return $this->isStateChangingMethod($request->getMethod())
            && !$this->isExemptPath($request->getRequestedUri());
    }

    private function isStateChangingMethod(HttpMethod $method): bool
    {
        return in_array($method, self::STATE_CHANGING_METHODS, true);
    }

    private function isExemptPath(string $uri): bool
    {
        foreach (self::CSRF_EXEMPT_PATHS as $exemptPath) {
            if (str_starts_with($uri, $exemptPath)) {
                return true;
            }
        }
        return false;
    }

    private function validateCsrfToken(Request $request): bool
    {
        // ✅ Use Request::all() - handles both POST and JSON
        $data = $request->all();

        if (empty($data)) {
            return false;
        }

        if (!isset($data['csrfToken']) || empty($data['csrfToken'])) {
            return false;
        }

        // if (!isset($data['frm_name']) || empty($data['frm_name'])) {
        //     return false;
        // }

        return $this->token->validate($data);
    }

    private function classifyFailure(Request $request): CsrfFailureReason
    {
        // 1. Origin check — security first.
        //    Uses the actual Request API: getHeaders()->get(), not getHeaderLine().
        $origin = $request->getHeaders()->get('Origin');
        $host = $request->getHeaders()->get('Host');
        if (is_string($origin) && $origin !== '' && is_string($host) && $host !== '') {
            $originHost = parse_url($origin, PHP_URL_HOST);
            if (is_string($originHost) && $originHost !== $host) {
                return CsrfFailureReason::ORIGIN_MISMATCH;
            }
        }

        $data = $request->all();

        // 2. No token in the request at all.
        if (empty($data['csrfToken'])) {
            return CsrfFailureReason::TOKEN_MISSING;
        }

        // 3. Token present but invalid.
        //    frm_name is optional by design (some button forms have no name).
        //    FORM_NAME_INVALID is reserved for when/if frm_name enforcement
        //    is enabled — currently unused.
        if (!$this->token->validate($data)) {
            return CsrfFailureReason::TOKEN_MISMATCH;
        }

        // Unreachable in practice — validateCsrfToken already returned true.
        return CsrfFailureReason::TOKEN_MISMATCH;
    }
}