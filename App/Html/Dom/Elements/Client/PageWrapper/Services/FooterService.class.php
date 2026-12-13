<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @extends AbstractCollectionEntityService<FooterMenuShow>
 */
class FooterService extends AbstractCollectionEntityService
{
    public function __construct(
        private readonly FooterMenuShowModel $model,
        FooterMenuCacheManagerFactory $factory,
        private readonly ResponsiveImageBuilder $images,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($factory->create(), $logger);
    }

    #[Override]
    public function getDefaultResponse(): array
    {
        return [
            new FooterResponse(
                image: $this->images->default(),
                entity: null,
                isDefault: true,
            ),
        ];
    }

    #[Override]
    protected function fetchEntitiesFromDbForPage(string $locator): array
    {
        $conditions = [
            'is_active' => true,
            ConditionListMode::MODE_FRONTEND->value => true,
        ];

        if ($locator !== 'index') {
            $conditions['page_target'] = $locator;
        }

        $result = $this->model->all($conditions);

        return $result->isSuccess() ? $result->asClass() : [];
    }

    #[Override]
    protected function fetchEntitiesFromDbByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $result = $this->model->all(['id' => ['IN', $ids]]);

        return $result->isSuccess() ? $result->asClass() : [];
    }

    #[Override]
    protected function buildResponses(array $entities): array
    {
        return array_map(
            fn (Entity $entity) => $this->createResponse($entity),
            $entities,
        );
    }

    protected function createResponse(Entity $entity): FooterResponse
    {
        return new FooterResponse(
            image: $this->buildImage($entity),
            entity: $entity instanceof FooterMenuShow ? $entity : null,
            isDefault: false,
        );
    }

    private function buildImage(Entity $entity): array
    {
        if (!$entity instanceof FooterMenuShow) {
            return $this->images->default();
        }

        $imageUrl = $this->extractImageUrl($entity);
        if (empty($imageUrl)) {
            return $this->images->default();
        }

        return $this->images->build(
            imageUrl: $imageUrl,
            alt: $entity->getTitle(),
            widths: ImageWidths::HERO,
            shape: is_array($imageUrl) ? ImageShape::LIST_OF_FLAT : ImageShape::FLAT,
        );
    }

    private function extractImageUrl(FooterMenuShow $entity): null|string|array
    {
        if (method_exists($entity, 'getImageUrl')) {
            return $entity->getImageUrl();
        }
        return null;
    }
}