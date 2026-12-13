<?php

declare(strict_types=1);

trait SqlKeywordHandlerTrait
{
    protected function applySqlKeywords(
        array $conditions,
        SqlSelectQueryBuilderInterface $anchor,
    ): array {
        $keywords = [
            'GROUP BY' => 'groupBy',
            'ORDER BY' => 'orderBy',
            'LIMIT' => 'limit',
            'OFFSET' => 'offset',
        ];

        $remaining = $conditions;

        foreach ($keywords as $keyword => $method) {
            if (isset($conditions[$keyword])) {
                $this->applyKeywordToBuilder($anchor, $method, $conditions[$keyword]);
                unset($remaining[$keyword]);
            }
        }

        return $remaining;
    }

    private function applyKeywordToBuilder(
        SqlSelectQueryBuilderInterface $qb,
        string $method,
        mixed $value,
    ): void {
        match ($method) {
            'orderBy' => $this->applyOrderBy($qb, $value),
            'groupBy' => $this->applyGroupBy($qb, $value),
            'limit' => $qb->limit((int) $value),
            'offset' => $qb->offset((int) $value),
            default => null,
        };
    }

    private function applyOrderBy(SqlSelectQueryBuilderInterface $qb, mixed $value): void
    {
        if (is_array($value)) {
            $orderByParams = [];
            foreach ($value as $key => $val) {
                $orderByParams[] = is_int($key) ? $val : $key . ' ' . $val;
            }
            $qb->orderBy(...$orderByParams);
            return;
        }

        if (is_string($value)) {
            $orderByParams = [];
            foreach (explode(',', $value) as $order) {
                $order = trim($order);
                if (!preg_match('/\s+(ASC|DESC)$/i', $order)) {
                    $order .= ' ASC';
                }
                $orderByParams[] = $order;
            }
            $qb->orderBy(...$orderByParams);
        }
    }

    private function applyGroupBy(SqlSelectQueryBuilderInterface $qb, mixed $value): void
    {
        if (is_array($value)) {
            foreach ($value as $column) {
                $qb->groupBy($column);
            }
            return;
        }
        $qb->groupBy($value);
    }
}