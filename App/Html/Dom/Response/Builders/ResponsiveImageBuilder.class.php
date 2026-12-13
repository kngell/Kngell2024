<?php

declare(strict_types=1);

final class ResponsiveImageBuilder
{
    public const array DEFAULT_IMAGE = [
        'fallback' => [
            'src' => '/public/assets/img/image 8.png',
            'srcset' => '/public/assets/img/image 8.png 400w',
            'alt' => 'Product image',
            'width' => 400,
            'height' => 300,
        ],
    ];

    private ?ImageOptimizer $optimizer = null;

    public function __construct(
        private readonly ImageOptimizerFactory $factory,
    ) {
    }

    /**
     * @param string|string[]|null $imageUrl null/empty → returns $fallback.
     * @param ImageWidths|array<string,int> $widths enum preset or explicit map
     */
    public function build(
        string|array|null $imageUrl,
        string $alt,
        ImageWidths|array $widths = ImageWidths::DEFAULT,
        ImageShape $shape = ImageShape::FLAT,
        bool $withThumbnail = false,
        ?array $fallback = null,
    ): array {
        $fallback ??= self::DEFAULT_IMAGE;

        if ($imageUrl === null || $imageUrl === '' || $imageUrl === []) {
            return $fallback;
        }

        $widthList = $widths instanceof ImageWidths ? $widths->values() : array_values($widths);
        $optimizer = $this->optimizer ??= $this->factory->create();

        return match ($shape) {
            ImageShape::FLAT => $this->flat($optimizer, (string) $imageUrl, $alt, $widthList),
            ImageShape::WRAPPED => $this->wrapped($optimizer, (string) $imageUrl, $alt, $widthList, $withThumbnail),
            ImageShape::LIST_OF_FLAT => $this->listOfFlat($optimizer, (array) $imageUrl, $alt, $widthList),
        };
    }

    public function default(): array
    {
        return self::DEFAULT_IMAGE;
    }

    /**
     * @param int[] $widths
     */
    private function flat(ImageOptimizer $o, string $url, string $alt, array $widths): array
    {
        $desktop = max($widths);

        return [
            'src' => $this->url($o, $url, $desktop),
            'srcset' => $this->srcset($o, $url, $widths),
            'alt' => $alt,
            'width' => $desktop,
            'height' => $this->height($o, $url, $desktop),
        ];
    }

    /**
     * @param int[] $widths
     */
    private function wrapped(ImageOptimizer $o, string $url, string $alt, array $widths, bool $withThumbnail): array
    {
        $result = ['fallback' => $this->flat($o, $url, $alt, $widths)];

        if ($withThumbnail) {
            $result['thumbnail'] = [
                'src' => $this->url($o, $url, min($widths)),
                'alt' => $alt,
            ];
        }

        return $result;
    }

    /**
     * @param array<string|int,string> $urls
     * @param int[] $widths
     *
     * @return array<string|int, array<string,mixed>>
     */
    private function listOfFlat(ImageOptimizer $o, array $urls, string $alt, array $widths): array
    {
        $result = [];
        foreach ($urls as $key => $url) {
            $result[$key] = $this->flat($o, $url, $alt, $widths);
        }
        return $result;
    }

    private function url(ImageOptimizer $o, string $path, int $width): ?string
    {
        return $o->optimize($path, $width)?->getUrl();
    }

    private function height(ImageOptimizer $o, string $path, int $width): ?int
    {
        return $o->optimize($path, $width)?->getHeight();
    }

    /**
     * @param int[] $widths
     */
    private function srcset(ImageOptimizer $o, string $path, array $widths): string
    {
        $parts = [];
        foreach ($widths as $width) {
            $parts[] = $this->url($o, $path, $width) . " {$width}w";
        }
        return implode(', ', $parts);
    }
}