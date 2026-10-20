<?php

declare(strict_types=1);
final readonly class EntityTableMeta
{
    /**
     * @param array{js?: string[], css?: string[], sectionClass?: string} $assets
     */
    public function __construct(
        public string $caption,
        public array $assets,
        public array $headerClass,
        public array $headerClassTop,
        public array $headerClassBottom,
        public array $bodyClass,
        public array $footerClass,
    ) {
    }
}