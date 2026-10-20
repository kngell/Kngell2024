<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @extends AbstractCollectionEntityService<StockEventShow>
 */
final class StockInCollectionService extends AbstractCollectionEntityService
{
    private ImageOptimizer $optimizer;

    public function __construct(
        private StockEventShowModel $model,
        private ImageOptimizerFactory $imageOptimizerFactory,
        EntityCacheFactory $factory,
        private readonly HtmlSectionPresentationService $presenter,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($factory->create(EntityKey::STOCK_EVENT), $logger);
    }

    /**
     * @return EntityResponseInterface[]
     */
    public function getDefaultResponse(): array
    {
        return [
            $this->createResponse([], null, true),
        ];
    }

    protected function fetchEntitiesFromDbForPage(string $page): array
    {
        $result = $this->model->all(
            $this->buildConditionsForPage($page),
            withRelations: true,
        );

        if (!$result->isSuccess()) {
            return [];
        }

        return $result->asClass();
    }

    protected function fetchEntitiesFromDbByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $result = $this->model->all(
            [
                ['id', 'in', $ids],
                ['event_type', '=', StockEventType::RECEIPT->value],
            ],
            withRelations: true,
        );

        if (!$result->isSuccess()) {
            return [];
        }

        return $result->asClass();
    }

    protected function buildResponses(array $entities): array
    {
        return array_map(
            fn (StockEventShow $event) => $this->createResponse(
                image: $this->buildResponsiveImageForEvent($event),
                entity: $event,
                isDefault: false,
            ),
            $entities,
        );
    }

    protected function createResponse(
        array $image,
        ?Entity $entity,
        bool $isDefault,
    ): EntityResponseInterface {
        return new StockEventResponse(
            image: $image,
            event: $entity instanceof StockReceiptEvent ? $entity : null,
            presenter: $this->presenter,
            isDefault: $isDefault,
        );
    }

    /**
     * @return array<int, array<int|string, mixed>>
     */
    private function buildConditionsForPage(string $page): array
    {
        $conditions = [
            ['event_type', '=', StockEventType::RECEIPT->value],
        ];

        if ($page === 'stockIn') {
            $conditions[] = [
                'reference_type',
                'in',
                [
                    StockReferenceType::PURCHASE_ORDER->value,
                    StockReferenceType::SUPPLIER_RETURN->value,
                    StockReferenceType::SUPPLIER_CREDIT->value,
                ],
            ];
        }

        return $conditions;
    }

    private function buildResponsiveImageForEvent(StockEventShow $event): array
    {
        $firstMovement = $event->getMovements()[0] ?? null;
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
}