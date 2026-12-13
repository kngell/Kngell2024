<?php

declare(strict_types=1);

class QueryResultFetcher
{
    private bool $fetchModeConfigured = false;
    private bool $fetchModeAsAssociative = false;

    /** @var array<int, mixed> */
    private array $cachedRows = [];

    private bool $isFullyFetched = false;

    /** @var array<int, array<int, mixed>> */
    private array $cachedColumns = [];

    /** @var array<mixed, mixed>|null */
    private ?array $cachedKeyPairs = null;

    public function __construct(
        private PDOStatement $pdoStatement,
        private QueryResultConfig $config,
    ) {
    }

    public function fetchFirst(): mixed
    {
        if (array_key_exists(0, $this->cachedRows)) {
            return $this->cachedRows[0];
        }

        if ($this->isFullyFetched) {
            return null;
        }

        $this->configureFetchMode();

        try {
            $row = $this->pdoStatement->fetch();
        } catch (PDOException $e) {
            $this->handleFetchException($e);
        }

        if ($row === false) {
            $this->isFullyFetched = true;
            return null;
        }

        $this->cachedRows[0] = $row;
        return $row;
    }

    public function fetchSingle(): mixed
    {
        return $this->fetchFirst();
    }

    /**
     * @return list<mixed>
     */
    public function fetchAll(): array
    {
        if ($this->isFullyFetched) {
            if (count($this->cachedRows) === 1) {
                return reset($this->cachedRows);
            }
            return array_values($this->cachedRows);
        }

        $this->configureFetchMode();

        try {
            $remaining = $this->pdoStatement->fetchAll();
        } catch (PDOException $e) {
            $this->handleFetchException($e);
        }

        $remainingRows = is_array($remaining) ? $remaining : [];

        // Preserve any row already fetched lazily (e.g., index 0 from fetchFirst())
        // without duplicating it when fetchAll() reads the rest of the statement.
        $prefix = [];
        for ($i = 0; array_key_exists($i, $this->cachedRows); $i++) {
            $prefix[] = $this->cachedRows[$i];
        }

        $this->cachedRows = array_values([...$prefix, ...$remainingRows]);
        $this->isFullyFetched = true;

        return $this->cachedRows;
    }

    public function fetchLast(): mixed
    {
        $rows = $this->fetchAll();
        return $rows !== [] ? $rows[array_key_last($rows)] : null;
    }

    /**
     * @return list<mixed>
     */
    public function fetchPage(int $page, int $perPage): array
    {
        $safePage = max(1, $page);
        $safePerPage = max(1, $perPage);
        $offset = ($safePage - 1) * $safePerPage;

        $allRows = $this->fetchAll();
        return array_slice($allRows, $offset, $safePerPage);
    }

    /**
     * @return list<mixed>
     */
    public function fetchColumn(int $columnIndex = 0): array
    {
        if (array_key_exists($columnIndex, $this->cachedColumns)) {
            return $this->cachedColumns[$columnIndex];
        }

        $results = $this->pdoStatement->fetchAll(PDO::FETCH_COLUMN, $columnIndex);
        $this->cachedColumns[$columnIndex] = is_array($results) ? array_values($results) : [];

        return $this->cachedColumns[$columnIndex];
    }

    /**
     * @return array<mixed, mixed>
     */
    public function fetchKeyPairs(): array
    {
        if ($this->cachedKeyPairs !== null) {
            return $this->cachedKeyPairs;
        }

        $results = $this->pdoStatement->fetchAll(PDO::FETCH_KEY_PAIR);
        $this->cachedKeyPairs = is_array($results) ? $results : [];

        return $this->cachedKeyPairs;
    }

    /**
     * @return array<int, mixed>
     */
    public function getCachedRows(): array
    {
        return $this->cachedRows;
    }

    public function isFullyFetched(): bool
    {
        return $this->isFullyFetched;
    }

    private function handleFetchException(PDOException $e): never
    {
        if (str_contains($e->getMessage(), 'no result set')) {
            throw new QueryResultException('Result set exhausted or not available', 0, $e);
        }

        throw $e;
    }

    private function configureFetchMode(): void
    {
        if ($this->fetchModeConfigured) {
            return;
        }

        $pdoFetchMode = $this->config->getPdoFetchMode();
        $className = $this->config->getClassName();
        $constructorArgs = $this->config->getConstructorArgs();

        try {
            $isClassFetch = ($pdoFetchMode & PDO::FETCH_CLASS) === PDO::FETCH_CLASS;

            if ($isClassFetch && !$this->fetchModeAsAssociative) {
                if ($className !== null) {
                    if ($constructorArgs !== []) {
                        $this->pdoStatement->setFetchMode($pdoFetchMode, $className, $constructorArgs);
                    } else {
                        $this->pdoStatement->setFetchMode($pdoFetchMode, $className);
                    }
                } else {
                    $this->pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
                }
            } elseif ($isClassFetch && $this->fetchModeAsAssociative) {
                $this->pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
            } elseif ($pdoFetchMode === PDO::FETCH_COLUMN) {
                $columnIndex = $this->config->getColumnIndex() ?? 0;
                $this->pdoStatement->setFetchMode(PDO::FETCH_COLUMN, $columnIndex);
            } else {
                $this->pdoStatement->setFetchMode($pdoFetchMode);
            }

            $this->fetchModeConfigured = true;
        } catch (PDOException $exception) {
            $this->pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
            $this->fetchModeConfigured = true;

            throw new QueryResultException(
                'Failed to set fetch mode: ' . $exception->getMessage(),
                (int) $exception->getCode(),
                $exception,
            );
        }
    }
}