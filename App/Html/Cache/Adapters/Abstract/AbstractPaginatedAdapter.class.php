<?php

declare(strict_types=1);
abstract class AbstractPaginatedAdapter implements PaginatedEntityAdapterInterface
{
    protected array $filters = [];
    protected array $sort = [];
    protected array $searchFields = ['name', 'slug'];

    public function __construct(
        protected Model $model,
        array $filters = [],
        array $sort = [],
    ) {
        $this->filters = $filters;
        if ($sort !== []) {
            $this->sort = $sort;
        }
    }

    abstract public function getEntityClass(): string;

    public function getAllKeys(int $page, int $perPage): array
    {
        $conditions = $this->buildConditions();
        $conditions['limit'] = $perPage;
        $conditions['offset'] = $page;

        if (!empty($this->sort)) {
            $conditions['ORDER BY'] = $this->sort;
        }

        return $this->model->{$this->getKeysMethod()}($page, $perPage, $conditions);
    }

    public function getEntitiesByIdentifiers(array $identifiers): array
    {
        return $this->model->{$this->getEntitiesMethod()}($identifiers);
    }

    public function getTotalCount(): int
    {
        return $this->model->{$this->getCountMethod()}($this->buildConditions());
    }

    protected function getKeysMethod(): string
    {
        return 'getAllAdminKeys';
    }

    protected function getEntitiesMethod(): string
    {
        return 'getAllByKeysForAdmin';
    }

    protected function getCountMethod(): string
    {
        return 'countAdminList';
    }

    protected function buildConditions(): array
    {
        $conditions = [];

        if (isset($this->filters['is_active'])) {
            $conditions['is_active'] = (bool) $this->filters['is_active'];
        }

        if (isset($this->filters['search']) && !empty($this->searchFields)) {
            $or = [];
            foreach ($this->searchFields as $field) {
                $or["{$field} LIKE"] = "%{$this->filters['search']}%";
            }
            $conditions['OR'] = $or;
        }

        return $conditions;
    }
}