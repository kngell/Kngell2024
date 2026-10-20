<?php

declare(strict_types=1);

abstract class BaseSearchController extends Controller
{
    protected const DEFAULT_LIMIT = 20;
    protected const MAX_LIMIT = 100;
    protected const MIN_LIMIT = 1;

    public function search(): Response
    {
        $page = max(1, (int) ($this->request->get('page') ?? 1));
        $limit = $this->clampLimit((int) ($this->request->get('limit') ?? static::DEFAULT_LIMIT));
        $search = trim((string) ($this->request->get('search') ?? ''));

        try {
            $result = $this->resolveSearchService()->search($page, $limit, $search);

            if ($this->request->isAjax()) {
                return $this->jsonResponse($result);
            }

            $partial = $this->getPartialView();
            if ($partial === null) {
                return $this->jsonResponse($result);
            }

            return $this->response($this->render($partial, [
                'result' => $result,
                'search' => $search,
            ]));
        } catch (Throwable $e) {
            $this->logger->error($this->getSearchLabel() . ' failed', [
                'controller' => static::class,
                'error' => $e->getMessage(),
                'page' => $page,
                'limit' => $limit,
                'search' => $search,
            ]);

            return $this->jsonResponse($this->errorPayload($page, $limit), HttpStatusCode::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    abstract protected function resolveSearchService(): SearchableInterface;

    abstract protected function getPartialView(): ?string;

    protected function getSearchLabel(): string
    {
        return 'Search';
    }

    protected function clampLimit(int $limit): int
    {
        return max(static::MIN_LIMIT, min(static::MAX_LIMIT, $limit));
    }

    protected function errorPayload(int $page, int $limit): array
    {
        return [
            'items' => [],
            'total' => 0,
            'page' => $page,
            'limit' => $limit,
            'hasMore' => false,
            'error' => 'An error occurred while searching',
        ];
    }
}