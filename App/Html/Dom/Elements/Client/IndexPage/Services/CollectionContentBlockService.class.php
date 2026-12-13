<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @extends AbstractCollectionEntityService<ContentBlockShow>
 */
final class CollectionContentBlockService extends AbstractCollectionEntityService
{
    /** @var array<string, array<string, int>> */
    private array $widthOverrides = [];

    public function __construct(
        private readonly ContentBlockShowModel $model,
        private readonly BlockType $blockType,
        ContentBlockCacheManagerFactory $factory,
        private readonly ResponsiveImageBuilder $images,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($factory->create(), $logger);
    }

    public function setWidths(array $widthOverrides): self
    {
        $this->widthOverrides = $widthOverrides;
        return $this;
    }

    /**
     * @return array<string, ContentBlockCollectionResponse>
     */
    public function getOrganizedForPage(?string $page = null, array $widthOverrides = []): array
    {
        if (!empty($widthOverrides)) {
            $this->setWidths($widthOverrides);
        }

        $responses = $this->get($page);
        $positionEnumClass = $this->blockType->getPositionEnum();

        $organized = [];
        foreach ($responses as $response) {
            if (!$response instanceof ContentBlockCollectionResponse) {
                continue;
            }
            $position = $response->getClass();
            if ($position === null) {
                continue;
            }
            $organized[$position] = $response;
        }

        return $organized;
    }

    #[Override]
    public function getDefaultResponse(): array
    {
        $positions = $this->blockType->getAllValues();

        $responses = [];
        foreach ($positions as $positionValue) {
            $responses[] = new ContentBlockCollectionResponse(
                image: $this->defaultImageForPosition($positionValue),
                entity: null,
                isDefault: true,
            );
        }
        return $responses;
    }

    #[Override]
    protected function fetchEntitiesFromDbForPage(string $locator): array
    {
        $conditions = array_merge(
            [
                'page_target', $locator,
                'OR', 'page_target is null',
                'AND', 'block_type' => $this->blockType->value,
                'AND', 'JSON_UNQUOTE(JSON_EXTRACT(block_metadata, "$.position"))' => $this->blockType->getAllValues(),
            ],
            [
                ConditionListMode::MODE_FRONTEND->value => true,
                SpecialConditions::CASE->value => ['page_target' => $locator],
            ],
        );
        $dbResult = $this->model->all($conditions, true);
        return $dbResult->isSuccess() ? $dbResult->asClass() : [];
    }

    #[Override]
    protected function fetchEntitiesFromDbByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $dbResult = $this->model->all(['id', 'in', $ids]);
        return $dbResult->isSuccess() ? $dbResult->asClass() : [];
    }

    #[Override]
    protected function buildResponses(array $entities): array
    {
        return array_map(
            fn (Entity $entity) => $this->createResponse($entity),
            $entities,
        );
    }

    protected function createResponse(Entity $entity): ContentBlockCollectionResponse
    {
        if (!$entity instanceof ContentBlockShow) {
            return new ContentBlockCollectionResponse(
                image: $this->images->default(),
                entity: null,
                isDefault: false,
            );
        }

        return new ContentBlockCollectionResponse(
            image: $this->buildImage($entity),
            entity: $entity,
            isDefault: false,
        );
    }

    private function buildImage(ContentBlockShow $entity): array
    {
        $image = $entity->get('image') ?? [];
        $imageUrl = $image['url'] ?? null;
        if ($imageUrl === null || (is_array($imageUrl) && $imageUrl === [])) {
            return [];
        }

        $positionValue = $entity->get('position');
        $positionEnumClass = $entity->getBlockType()->getPositionEnum();
        $positionEnum = $positionEnumClass::tryFrom($positionValue);
        $widths = $positionEnum?->getWidths() ?? ImageWidths::BANNER->values();

        $override = $this->widthOverrides[$positionValue] ?? [];
        $effectiveWidths = array_merge($widths, $override);

        return $this->images->build(
            imageUrl: $imageUrl,
            alt: $entity->getTitle() ?? 'Banner',
            widths: $effectiveWidths,
            shape: is_array($imageUrl) ? ImageShape::LIST_OF_FLAT : ImageShape::FLAT,
        );
    }

    private function defaultImageForPosition(string $positionValue): array
    {
        $positionEnumClass = $this->blockType->getPositionEnum();
        $positionEnum = $positionEnumClass::tryFrom($positionValue);
        $widths = $positionEnum?->getWidths() ?? ImageWidths::BANNER->values();
        $override = $this->widthOverrides[$positionValue] ?? [];
        $effectiveWidths = array_merge($widths, $override);

        return [
            'src' => '/storage/cache/pages/images/default-banner.jpg',
            'srcset' => '/storage/cache/pages/images/default-banner.jpg ' . max($effectiveWidths) . 'w',
            'alt' => 'Default banner',
            'width' => max($effectiveWidths),
            'height' => 600,
        ];
    }
}