<?php

declare(strict_types=1);

class ProductModel extends AbstractSaveModel
{
    private const SEARCHABLE_COLUMNS = ['name', 'sku'];

    public function findBySku(string $sku): ?Product
    {
        return $this->one(['sku' => $sku])->asClass();
    }

    public function getProductWithPaths(): array
    {
        $query = $this->em->setEntity($this->entity)->createQueryBuilder();

        $query->select('main_image', 'main_video')
            ->where(function ($query) {
                $query->where('main_image', '!=', '')
                    ->orWhere('main_video', '!=', '');
            })
            ->build();

        return $this->em->persist()->getQueryResult()->asArray();
    }

    public function deleteEntity(Product $product, ?string $deleteOption = null): QueryResult
    {
        $params = [];
        if ($deleteOption !== null) {
            $params[self::DELETE_OPTION] = $deleteOption;
        }
        $params['defaultEntity'] = $product;
        return $this->delete($params);
    }

    public function getProductById(int|string $id, ?string $field = null): ?Product
    {
        $product = null;

        if ($field !== null) {
            $product = $this->one([$field => $id]);
        } elseif (is_int($id) || ctype_digit((string) $id)) {
            $product = $this->find((int) $id);
        } elseif ($this->isValidUuid((string) $id)) {
            $product = $this->one(['public_id' => $id]);
        } else {
            throw new ModelRuntimeException("Invalid identifier: {$id}");
        }

        return $product?->exists() ? $product->asClass() : null;
    }

    public function getProductsWithColumns(
        array $columns,
        int $page = 1,
        int $limit = 20,
        string $search = '',
    ): array {
        $conditions = $this->buildSearchConditions($search);
        $results = $this->page($page, $limit, $conditions, $columns);

        return $results->isSuccess() ? $results->asArray() : [];
    }

    public function countProducts(string $search = ''): int
    {
        return $this->count($this->buildSearchConditions($search));
    }

    public function deleteProductByUuid(string $uuid, ?string $deleteOption = null): ?QueryResult
    {
        $params = ['public_id' => $uuid];
        if ($deleteOption !== null) {
            $params['deleteOption'] = $deleteOption;
        }

        return parent::delete($params);
    }

    protected function validateData(array $data): void
    {
    }

    protected function generateMissingFields(array $data): array
    {
        $data = $this->generatePublicId($data);

        if (empty($data['slug']) && $this->entity->hasProperty('slug')) {
            $data['slug'] = $this->generateUniqueSlug($data['name']);
        }

        $defaults = [
            'status_id' => 1,
            'stock_quantity' => 0,
            'stock_status_id' => 1,
        ];

        foreach ($defaults as $field => $value) {
            if (empty($data[$field])) {
                $data[$field] = $value;
            }
        }

        return $data;
    }

    /**
     * Build the search conditions used by BOTH page() and count().
     *
     * Shape is the flat token list expected by ConditionSegmenterTrait:
     *   ['(', col, op, val, ')', 'OR', '(', col, op, val, ')']
     *
     * Uses `!== ''` (not empty()) so searching for "0" is honored.
     * Does NOT lowercase — case handling is delegated to DB collation.
     * If you migrate to a case-sensitive collation (Postgres, MySQL _bin/_cs),
     * wrap both sides: LOWER(col) LIKE '%' . mb_strtolower($search) . '%'
     * and mirror the change here.
     */
    private function buildSearchConditions(string $search): array
    {
        if ($search === '') {
            return [];
        }

        $clauses = [];
        foreach (self::SEARCHABLE_COLUMNS as $i => $column) {
            if ($i > 0) {
                $clauses[] = 'OR';
            }
            $clauses[] = '(';
            $clauses[] = $column;
            $clauses[] = 'like';
            $clauses[] = '%' . $search . '%';
            $clauses[] = ')';
        }

        return $clauses;
    }

    private function isValidUuid(string $uuid): bool
    {
        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            $uuid,
        );
    }
}