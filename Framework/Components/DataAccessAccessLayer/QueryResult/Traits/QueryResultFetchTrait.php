<?php

declare(strict_types=1);

trait QueryResultFetchTrait
{
    /**
     * @return list<mixed>
     */
    public function fetchAll(): array
    {
        $this->initialize();
        $this->operation = 'all';

        $results = $this->fetcher->fetchAll();
        return $this->paginator->applyPagination($results, 'all');
    }

    public function all(): self
    {
        $this->operation = 'all';
        return $this;
    }

    public function fetchFirst(): mixed
    {
        $this->initialize();
        $this->operation = 'first';

        if ($this->paginator->getLimit() !== null && $this->paginator->getLimit() > 1) {
            $results = $this->fetcher->fetchAll();
            $limited = array_slice($results, 0, $this->paginator->getLimit());
            return $limited[0] ?? null;
        }

        return $this->fetcher->fetchFirst();
    }

    public function first(): self
    {
        $this->operation = 'first';
        return $this;
    }

    public function fetchLast(): mixed
    {
        $this->initialize();
        $this->operation = 'last';

        if ($this->paginator->getLastLimit() !== null && $this->paginator->getLastLimit() > 1) {
            $results = $this->fetcher->fetchAll();
            $limited = array_slice($results, -$this->paginator->getLastLimit());
            return $limited[0] ?? null;
        }

        return $this->fetcher->fetchLast();
    }

    public function last(): self
    {
        $this->operation = 'last';
        return $this;
    }

    public function single(): self
    {
        $this->operation = 'single';
        return $this;
    }

    public function fetchSingle(): mixed
    {
        $this->initialize();
        $this->operation = 'single';
        return $this->fetcher->fetchSingle();
    }
}