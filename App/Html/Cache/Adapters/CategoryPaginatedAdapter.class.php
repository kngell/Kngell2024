<?php

declare(strict_types=1);

final class CategoryPaginatedAdapter extends AbstractPaginatedAdapter
{
    protected string $identifierPrefix = 'c_';

    public function __construct(
        CategoryModel $model,
        array $filters = [],
        array $sort = ['order_index' => 'ASC', 'name' => 'ASC'],
    ) {
        parent::__construct($model, $filters, $sort);
    }

    public function getEntityClass(): string
    {
        return Category::class;
    }

    protected function buildConditions(): array
    {
        $conditions = parent::buildConditions();
        return array_merge($conditions, ['parent_id is null']);
    }
}