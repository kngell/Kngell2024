<?php

declare(strict_types=1);

enum ImageWidths
{
    /**
     * @return int[]
     */
    public function values(): array
    {
        return match ($this) {
            self::DEFAULT => [150, 250, 350],
            self::PRODUCT => [150, 250, 350],
            self::CATEGORY => [200, 300, 400],
            self::HERO => [640, 1024, 1920],
            self::BANNER => [640, 1024, 1920],
        };
    }
    case DEFAULT;
    case PRODUCT;
    case CATEGORY;
    case HERO;
    case BANNER;
}