<?php

declare(strict_types=1);

#[SelectOptionConfig(
    selectLabel: '',
    entityClass: User::class,
    labelMethod: 'getFullName',
    defaultOptions: ['' => '-- Select a Section --', '1' => 'Hero'],
)]
class UserOptionsService extends AbstractSelectOptionsService
{
    public function __construct(
        private UserModel $model,
    ) {
    }

    protected function fetchOptions(bool $active = true): array
    {
        $conditions = $active ? ['is_active', true] : [];
        $entities = $this->model->all($conditions)->asClass();
        return $this->processEntities($entities);
    }
}