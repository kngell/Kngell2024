<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @extends AbstractSingleEntityService<StockEventShow>
 */
final class StockEventService extends AbstractSingleEntityService
{
    private ImageOptimizer $optimizer;

    public function __construct(
        private StockEventShowModel $model,
        private ImageOptimizerFactory $imageOptimizerFactory,
        EntityCacheFactory $factory,
        private readonly HtmlSectionPresentationService $presenter,
        private readonly EntityFactory $entityFactory,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($factory->create(EntityKey::STOCK_EVENT_SHOW), $logger);
    }

    public function getDefaultResponse(): EntityResponseInterface
    {
        return new StockEventResponse(
            image: [],
            event: null,
            presenter: $this->presenter,
            entityFactory: $this->entityFactory,
            isDefault: true,
        );
    }

    protected function fetchEntityFromDb(string $page): ?Entity
    {
        $id = $this->extractIdFromPage($page);
        if ($id === null) {
            return null;
        }
        $conditions = [
            'id', $id,
        ];
        $conditions[ConditionListMode::MODE_ADMIN->value] = true;
        $result = $this->model->one($conditions);
        return $result->isSuccess() ? $result->asClass() : null;
    }

    protected function fetchEntityByIdFromDb(string $id): ?Entity
    {
        return $this->model->findShow((int) $id);
    }

    protected function buildResponsiveImage(Entity $entity): array
    {
        if (!$entity instanceof StockEventShow) {
            return $this->getDefaultImageData();
        }

        $firstMovement = $entity->getMovements()[0] ?? null;
        if ($firstMovement === null) {
            return $this->getDefaultImageData();
        }

        $imageUrl = $firstMovement->getProduct()->getMainImage();
        if ($imageUrl === null) {
            return $this->getDefaultImageData();
        }

        if (!isset($this->optimizer)) {
            $this->optimizer = $this->imageOptimizerFactory->create();
        }

        $widths = $this->widths ?: [
            'mobile' => 150,
            'tablet' => 250,
            'desktop' => 350,
        ];

        return [
            'fallback' => [
                'src' => $this->getOptimizedUrl($this->optimizer, $imageUrl, $widths['desktop']),
                'srcset' => $this->generateSrcSet($this->optimizer, $imageUrl, array_values($widths)),
                'alt' => $firstMovement->getProduct()->getName(),
                'width' => $widths['desktop'],
                'height' => $this->getOptimizedHeight($this->optimizer, $imageUrl, $widths['desktop']),
            ],
            'thumbnail' => [
                'src' => $this->getOptimizedUrl($this->optimizer, $imageUrl, $widths['mobile']),
                'alt' => $firstMovement->getProduct()->getName(),
            ],
        ];
    }

    protected function createResponse(
        array $image,
        ?Entity $entity,
        bool $isDefault,
    ): EntityResponseInterface {
        return new StockEventResponse(
            image: $image,
            event: $entity instanceof StockEventShow ? $entity : null,
            presenter: $this->presenter,
            entityFactory: $this->entityFactory,
            isDefault: $isDefault,
        );
    }

    private function extractIdFromPage(string $page): ?int
    {
        if (ctype_digit($page)) {
            return (int) $page;
        }

        if (preg_match('/:(\d+)$/', $page, $m) === 1) {
            return (int) $m[1];
        }

        return null;
    }
}