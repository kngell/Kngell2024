<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

final class ContentBlockServiceFactory
{
    public function __construct(
        private readonly ContentBlockModel $model,
        private readonly ContentBlockShowModel $showModel,
        private readonly ContentBlockCacheManagerFactory $factory,
        private readonly ResponsiveImageBuilder $images,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function create(BlockType $blockType): CacheableSectionServiceInterface
    {
        return match ($blockType) {
            BlockType::HERO, BlockType::SUMMER_BANNER => new SingleContentBlockService(
                $this->model,
                $blockType,
                $this->factory->setBlockType($blockType),
                $this->images,
                $this->logger,
            ),
            BlockType::SMALL_BANNER, BlockType::BIG_BANNER => new CollectionContentBlockService(
                $this->showModel,
                $blockType,
                $this->factory->setBlockType($blockType),
                $this->images,
                $this->logger,
            ),
        };
    }
}