<?php

declare(strict_types=1);

final class ContentBlockFormLayoutFactory
{
    public function create(BlockType $blockType): ContentBlockFormLayoutInterface
    {
        $page = $blockType->getPageTitle();
        return match ($blockType) {
            BlockType::SUMMER_BANNER => new SummerBlockFormLayout($page),
            BlockType::SMALL_BANNER,
            BlockType::BIG_BANNER,
            BlockType::HERO,
            BlockType::BANNER_SQUARE,
            BlockType::BANNER_LEFT_WIDE,
            BlockType::DISCOUNT_ROW => new RegularBlockFormLayout($page),
        };
    }
}
