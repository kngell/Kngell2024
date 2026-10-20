<?php

declare(strict_types=1);

#[SelectOptionConfig(
    selectLabel: '',
    entityClass: Product::class,
    labelMethod: 'getName',
    defaultOptions: ['' => '-- Select a Product --', '' => ''],
)]
class ProductOptionsService extends AbstractSelectOptionsService
{
    public function __construct(
        private ProductModel $model,
    ) {
    }

    protected function fetchOptions(bool $active = true): array
    {
        $conditions = $active ? ['is_active', true] : [];
        $entities = $this->model->all($conditions)->asClass();
        return $this->processEntities($entities);
    }
}