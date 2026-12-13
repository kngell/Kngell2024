<?php

declare(strict_types=1);

/**
 * @method string resolveRedirectUrlSafe(?string $fallback = null)
 *
 * @property EntityRoutes $routes
 * @property ?EntityVariantInterface $variant
 */
trait HandlesControllerErrorsTrait
{
    /**
     * Uniform error handling for entity-scoped controllers.
     *
     * @param string       $operation         Short label, e.g. "list", "save", "deletion", "confirm".
     * @param list<string> $rewritePhrases    Substrings whose presence means "not yet configured" — the message is rewritten.
     * @param string|null  $redirectFallback  Used when no entity is resolved or no redirect can be derived.
     * @param bool         $avoidSelfRedirect When true, redirects to $redirectFallback (or DEFAULT_REDIRECT) if the resolved
     *                                        URL equals the current URL or the request URI. Prevents redirect loops.
     */
    protected function handleError(
        Throwable $e,
        string $operation,
        array $rewritePhrases = [],
        ?string $redirectFallback = null,
        bool $avoidSelfRedirect = false,
    ): Response {
        $isAjax = $this->request->isAjax();
        $redirectUrl = $this->resolveRedirectUrlSafe($redirectFallback);
        $label = $this->currentMeta?->displayName ?? 'Entity';

        error_log(sprintf('%s %s failed: %s', $label, $operation, $e->getMessage()));

        if ($avoidSelfRedirect) {
            $redirectUrl = $this->avoidSelfRedirect($redirectUrl, $redirectFallback);
        }

        $msg = $this->rewriteMessage($e->getMessage(), $operation, $label, $rewritePhrases);

        return $this->respondError(
            $isAjax,
            $msg,
            $redirectUrl,
            MessageType::WARNING,
            HttpStatusCode::HTTP_BAD_REQUEST,
        );
    }

    protected function resolveRedirectUrlSafe(?string $fallback = null): string
    {
        try {
            if ($this->currentEntityKey !== null) {
                return $this->routes->listUrl(
                    $this->currentEntityKey,
                    $this->variant,
                );
            }
        } catch (Throwable) {
        }

        try {
            $history = $this->getNavigationHistory()->getRedirectUrl();
            if (!empty($history)) {
                return $history;
            }
        } catch (Throwable) {
        }

        return $fallback ?? DeletionFlowConfig::DEFAULT_REDIRECT->value;
    }

    private function avoidSelfRedirect(string $redirect, ?string $fallback): string
    {
        $safe = $fallback ?? DeletionFlowConfig::DEFAULT_REDIRECT->value;

        try {
            $current = $this->getNavigationHistory()->getCurrentUrl();
            if ($redirect === $current) {
                return $safe;
            }
        } catch (Throwable) {
        }

        try {
            if ($redirect === $this->request->getRequestedUri()) {
                return $safe;
            }
        } catch (Throwable) {
        }

        return $redirect;
    }

    /**
     * Return the block type only if the consuming controller declares one.
     * Avoids "undefined property" warnings on controllers that aren't BlockType-aware.
     */
    private function resolveBlockTypeForRoutes(): ?BlockType
    {
        if (!property_exists($this, 'blockType')) {
            return null;
        }
        /* @var ?BlockType $bt */
        return $this->blockType ?? null;
    }

    /**
     * @param list<string> $phrases
     */
    private function rewriteMessage(
        string $message,
        string $operation,
        string $label,
        array $phrases,
    ): string {
        foreach ($phrases as $phrase) {
            if (str_contains($message, $phrase)) {
                return sprintf('%s for "%s" is not yet available.', ucfirst($operation), $label);
            }
        }

        return $message;
    }
}