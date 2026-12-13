<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @extends AbstractSingleEntityService<ContentBlock>
 */
final class SingleContentBlockService extends AbstractSingleEntityService
{
    public function __construct(
        private readonly ContentBlockModel $model,
        private readonly BlockType $blockType,
        ContentBlockCacheManagerFactory $factory,
        private readonly ResponsiveImageBuilder $images,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($factory->create(), $logger);
    }

    #[Override]
    public function getDefaultResponse(): EntityResponseInterface
    {
        return new ContentBlockResponse(
            image: $this->images->default(),
            contentBlock: null,
            isDefault: true,
        );
    }

    #[Override]
    protected function fetchEntityFromDb(string $locator): ?Entity
    {
        $conditions = array_merge(
            [
                'page_target', $locator,
                'OR', 'page_target is null',
                'AND', 'block_type' => $this->blockType->value,
            ],
            [
                ConditionListMode::MODE_FRONTEND->value => true,
                SpecialConditions::CASE->value => ['page_target' => $locator],
            ],
        );
        $result = $this->model->one($conditions);
        return $result->isSuccess() ? $result->asClass() : null;
    }

    #[Override]
    protected function fetchEntityByIdFromDb(string $id): ?Entity
    {
        $result = $this->model->one(['id', (int) $id]);
        return $result->isSuccess() ? $result->asClass() : null;
    }

    #[Override]
    protected function createResponse(Entity $entity): EntityResponseInterface
    {
        return new ContentBlockResponse(
            image: $this->buildImage($entity),
            contentBlock: $entity instanceof ContentBlock ? $entity : null,
            isDefault: false,
        );
    }

    private function buildImage(Entity $entity): array
    {
        if (!$entity instanceof ContentBlock) {
            return $this->images->default();
        }

        $imageUrl = $this->extractImageUrl($entity);
        if (empty($imageUrl)) {
            return $this->images->default();
        }

        $alt = $entity->getTitle() ?? 'Content block';

        if (is_array($imageUrl)) {
            $result = [];
            foreach ($imageUrl as $key => $url) {
                $result[$key] = $this->images->build(
                    imageUrl: $url,
                    alt: $alt,
                    widths: ImageWidths::HERO,
                    shape: ImageShape::FLAT,
                );
            }
            return $result;
        }

        return $this->images->build(
            imageUrl: $imageUrl,
            alt: $alt,
            widths: ImageWidths::HERO,
            shape: ImageShape::FLAT,
        );
    }

    private function extractImageUrl(ContentBlock $entity): null|string|array
    {
        $image = $entity->get('image');
        return match ($entity->getBlockType()) {
            BlockType::HERO => $image['url'] ?? '',
            BlockType::SUMMER_BANNER => $image,
            default => '',
        };
    }
}