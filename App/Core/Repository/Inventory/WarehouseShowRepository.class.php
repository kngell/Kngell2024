<?php

declare(strict_types=1);

class WarehouseShowRepository extends Repository
{
    protected const array COLUMN_MAPS = [
        'warehouse' => [
            'id', 'name', 'code', 'address_line1', 'address_line2', 'city', 'state', 'postal_code', 'phone', 'email', 'is_active', 'is_primary', 'created_at', 'updated_at', 'deleted_at',
        ],
        'country' => [
            'id', 'iso_code', 'iso3_code', 'numeric_code', 'name', 'official_name', 'postal_code_required', 'postal_code_regex', 'state_required', 'state_label', 'phone_prefix', 'region', 'subregion', 'vat_rate', 'is_active', 'created_at', 'updated_at',
        ],
        'user' => ['user_id', 'first_name', 'last_name', 'user_name', 'display_name', 'email', 'phone'],
    ];

    public function fetchIds(array $conditions = [], ?int $limit = null, ?int $offset = null, ?string $keyField = null): void
    {
        try {
            $qb = $this->em->createQueryBuilder();
            $select = $this->buildQuery($conditions, [$keyField ?? 'warehouse.id'], $qb);

            if ($limit !== null) {
                $select->limit($limit);
            }
            if ($offset !== null) {
                $select->offset($offset);
            }

            $select->build();
            // $this->debugSql($qb);
        } catch (Throwable $th) {
            throw new RepositoryException('Cache lookup failed: ' . $th->getMessage(), 0, $th);
        }
    }

    public function findOneBy(array $conditions = [], array $columns = []): void
    {
        try {
            $qb = $this->em->createQueryBuilder();
            $select = $this->buildQuery($conditions, null, $qb);
            $select->build();
            // $this->debugSql($qb);
        } catch (Throwable $th) {
            throw $th;
        }
    }

    public function findByID(int|string $id): void
    {
        if (empty($id)) {
            throw new RepositoryInvalidArgumentException('There is no product to find');
        }

        try {
            $qb = $this->em->createQueryBuilder();
            $find = $this->buildQuery(['warehouse.id' => $id], null, $qb);
            $find->build();
            $this->debugSql($qb);
        } catch (Throwable $th) {
            throw new RepositoryException('Failed to find Product: ' . $th->getMessage(), 0, $th);
        }
    }

    public function findBy(array $conditions = [], ?int $limit = null, ?int $offset = null, array $columns = []): void
    {
        $qb = $this->em->createQueryBuilder();
        $select = $this->buildQuery($conditions, null, $qb);
        if ($limit) {
            $select->limit($limit);
        }
        if ($offset) {
            $select->offset($offset);
        }
        $select->build();
        // $this->debugSql($qb);
    }

    public function count(array $conditions): void
    {
        $qb = $this->em->createQueryBuilder();
        $qb->with('countbl')
        ->body($this->buildQuery($conditions, ['warehouse.id'], $qb))
        ->mainquery(
            $qb->select('count(*) as totalRecord')
            ->from('countbl'),
        )->build();
        // $this->debugSql($qb);
    }

    private function buildQuery(array $conditions, ?array $columns, SqlCompositeQueryBuilderInterface $qb): SqlSelectQueryBuilderInterface
    {
        if ($columns === null) {
            $columns = $this->getAllColumns();
        }
        $mode = $this->extractModeFromConditions($conditions);
        $baseConditions = $this->buildModeConditions($conditions, $mode);

        if ($this->hasLimitOrOffset($baseConditions)) {
            [$conditions, $extractedLimit, $extractedOffset] = $this->extractLimitOffset($conditions);
            $limit = $limit ?? $extractedLimit;
            $offset = $offset ?? $extractedOffset;
        }

        $select = $qb->selectWithAlias($columns)
           ->distinct()
           ->from('warehouse')
           ->leftJoin('country')->on('country_id', 'country.id')
           ->leftJoin('user')->on('managed_by', 'user.user_id');

        $orderBy = $this->extractOrderBy($conditions);
        if (!empty($conditions)) {
            $this->applyMixedConditions($select, $conditions);
        }

        if (!empty($orderBy)) {
            $this->applySqlKeywords(
                $orderBy,
                $select,
            );
        }
        return $select;
    }
}