<?php

declare(strict_types=1);

#[SelectOptionConfig(
    selectLabel: '',
    entityClass: Warehouse::class,
    labelMethod: 'getName',
    defaultOptions: ['' => '-- Select a Warehouse --', '1' => ''],
)]
class WarehouseOptionsService extends AbstractSelectOptionsService
{
    public function __construct(
        private WarehouseModel $brandModel,
    ) {
    }

    protected function fetchOptions(bool $active = true): array
    {
        $conditions = $active ? ['is_active', true] : [];
        $brands = $this->brandModel->all($conditions)->asClass();
        return $this->processEntities($brands);
    }
}