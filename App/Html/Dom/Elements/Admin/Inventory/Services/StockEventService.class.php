<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @extends AbstractSingleEntityService<StockEventShow>
 */
final class StockEventService extends AbstractSingleEntityService
{
    public function __construct(
        private readonly StockEventShowModel $model,
        EntityCacheFactory $factory,
        private readonly ResponsiveImageBuilder $images,
        private readonly EntityFactory $entityFactory,
        private readonly StockCostCalculator $movementCalculator,
        private readonly StockLevelService $stockLevelService,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($factory->create(EntityKey::STOCK_EVENT_SHOW), $logger);
    }

    #[Override]
    public function getDefaultResponse(): EntityResponseInterface
    {
        return new StockEventResponse(
            image: $this->images->default(),
            event: null,
            entityFactory: $this->entityFactory,
            movementCalculator: $this->movementCalculator,
            stockLevelService: $this->stockLevelService,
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
        return $this->model->findShow((int) $id);
    }

    #[Override]
    protected function createResponse(Entity $entity): EntityResponseInterface
    {
        return new StockEventResponse(
            image: $this->buildImage($entity),
            event: $entity instanceof StockEventShow ? $entity : null,
            entityFactory: $this->entityFactory,
            movementCalculator: $this->movementCalculator,
            stockLevelService: $this->stockLevelService,
            isDefault: false,
        );
    }

    private function buildImage(Entity $entity): array
    {
        if (!$entity instanceof StockEventShow) {
            return $this->images->default();
        }

        $movement = $entity->getMovements()[0] ?? null;
        if ($movement === null) {
            return $this->images->default();
        }

        $product = $movement->getProduct();

        return $this->images->build(
            imageUrl: $product->getMainImage(),
            alt: $product->getName(),
            widths: ImageWidths::DEFAULT,
            shape: ImageShape::WRAPPED,
            withThumbnail: true,
        );
    }
}