<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

class WarehouseService extends AbstractSingleEntityService
{
    public function __construct(
        private readonly WarehouseShowModel $model,
        EntityCacheFactory $factory,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($factory->create(EntityKey::WAREHOUSE_SHOW), $logger);
    }

    #[Override]
    public function getDefaultResponse(): EntityResponseInterface
    {
        return new WarehouseResponse(
            image: [],
            warehouse: null,
            isDefault: true,
        );
    }

    #[Override]
    protected function fetchEntityFromDb(string $locator): ?Entity
    {
        $id = $this->extractIdFromPage($locator);
        if ($id === null) {
            return null;
        }

        $conditions = ['id', $id];
        $conditions[ConditionListMode::MODE_ADMIN->value] = true;

        $result = $this->model->one($conditions);

        return $result->isSuccess() ? $result->asClass() : null;
    }

    #[Override]
    protected function fetchEntityByIdFromDb(string $id): ?Entity
    {
        $result = $this->model->find($id);
        if ($result->isSuccess()) {
            return $result->asClass();
        }
        return null;
    }

    #[Override]
    protected function createResponse(Entity $entity): EntityResponseInterface
    {
        return new WarehouseResponse(
            image: [],
            warehouse:$entity instanceof WarehouseShow ? $entity : null,
            isDefault: false,
        );
    }
}