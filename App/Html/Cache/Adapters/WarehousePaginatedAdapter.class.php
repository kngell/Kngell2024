<?php

declare(strict_types=1);

final class WarehousePaginatedAdapter extends AbstractPaginatedAdapter
{
    protected string $identifierPrefix = 'w_';

    public function __construct(
        WarehouseShowModel $model,
        array $filters = [],
        array $sort = ['name' => 'ASC'],
    ) {
        parent::__construct($model, $filters, $sort);
    }

    public function getEntityClass(): string
    {
        return WarehouseShow::class;
    }

    protected function buildConditions(): array
    {
        $conditions = parent::buildConditions();
        return array_merge($conditions, ['deleted_at is null']);
    }

    protected function getKeyField(): string
    {
        $keyField = parent::getKeyField();

        if (method_exists($this->model, 'hasRelationShips') && $this->model->hasRelationShips()) {
            return $keyField ? $this->identifierPrefix . $keyField : 'c_public_id';
        }

        return $keyField;
    }
}