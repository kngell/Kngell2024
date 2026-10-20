<?php

declare(strict_types=1);
trait NormalizesAssetsTrait
{
    /**
     * Accept either:
     *   { assets: [strings], sectionClass: '...' }
     *   { js: [...], css: [...], sectionClass: '...' }
     * Always return the runtime shape.
     */
    protected function normalizeAssets(array $assets): array
    {
        if ($assets === []) {
            return [];
        }
        if (array_key_exists('assets', $assets)) {
            return $assets;
        }
        return [
            'assets' => array_merge($assets['js'] ?? [], $assets['css'] ?? []),
            'sectionClass' => $assets['sectionClass'] ?? '',
        ];
    }
}