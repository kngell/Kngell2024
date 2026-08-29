<?php

declare(strict_types=1);

final readonly class AssetsOld
{
    private const EXCLUDED_JS = [
        'ckeditor',
        '/vendor/ckeditor.js',
        'js/vendor/ckeditor.js',
    ];

    private array $assets;

    public function __construct(private readonly FileSearchInterface $fileSearch, private readonly HtmlBuilder $htmlBuilder)
    {
        $assetsFile = $fileSearch->findFile(APP, 'assets.json')->getPathname();
        $this->assets = (new JsonFile($assetsFile))->getContentAsArray();
    }

    public function getCss(array|string|null $paths = null): string
    {
        if ($paths === null) {
            return '';
        }

        $paths = is_array($paths) ? $paths : [$paths];
        $cssFiles = [];

        foreach ($paths as $path) {
            $file = $this->getDirectAsset($path);
            if (!empty($file) && !in_array($file, $cssFiles, true)) {
                $cssFiles[] = $file;
            }
        }

        return $this->renderCssTags($cssFiles);
    }

    public function getJs(array|string|null $paths, bool $flag = true, bool $includeCkEditor = false): string
    {
        if ($paths === null) {
            return '';
        }

        $paths = is_array($paths) ? $paths : [$paths];
        $jsFiles = [];

        foreach ($paths as $path) {
            $file = $this->getDirectAsset($path);
            if (!empty($file)) {
                if (!$includeCkEditor && $this->isExcludedJs($file)) {
                    continue;
                }
                if (!in_array($file, $jsFiles, true)) {
                    $jsFiles[] = $file;
                }
            }
        }

        return $this->renderJsTag($jsFiles, $flag);
    }

    public function getCkEditor(bool $flag = true): string
    {
        $ckeditorPath = $this->assets['ckeditor'] ?? '';
        if (empty($ckeditorPath)) {
            return '';
        }

        return $this->htmlBuilder->tag('script')->src($ckeditorPath)->defer($flag)->generate();
    }

    private function getDirectAsset(string $path): string
    {
        return $this->assets[$path] ?? '';
    }

    private function isExcludedJs(string $file): bool
    {
        foreach (self::EXCLUDED_JS as $excluded) {
            if (str_contains($file, $excluded)) {
                return true;
            }
        }
        return false;
    }

    private function renderCssTags(array $files): string
    {
        if (empty($files)) {
            return '';
        }

        $scripts = [];
        foreach ($files as $file) {
            $scripts[] = $this->htmlBuilder->tag('link')->attr('rel', 'stylesheet')->href($file)->generate();
        }
        return implode('', $scripts);
    }

    private function renderJsTag(array $files, bool $flag = true): string
    {
        if (empty($files)) {
            return '';
        }
        $scripts = [];
        foreach ($files as $file) {
            $scripts[] = $this->htmlBuilder->tag('script')->src($file)->attr('type', 'text/javascript')->defer($flag)->generate();
        }
        return implode('', $scripts);
    }
}