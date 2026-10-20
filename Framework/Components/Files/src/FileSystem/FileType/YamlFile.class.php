<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

final class YamlFile
{
    private readonly FileSearchInterface $fileSearch;
    private string $configPath;

    public function __construct(
        ?FileSearchInterface $fileSearch = null,
        ?string $configPath = null,
    ) {
        $this->fileSearch = $fileSearch ?? new FileSearchManager();
        $this->configPath = $configPath ?? CONFIG_PATH . DS;
    }

    public function load(string $yamlFile): array
    {
        if (file_exists($yamlFile)) {
            return $this->parseFile($yamlFile);
        }
        $files = $this->findYamlFiles($yamlFile);
        if (empty($files)) {
            throw new RuntimeException(
                sprintf('YAML file "%s" not found in "%s"', $yamlFile, $this->configPath),
            );
        }

        // If multiple files found, check for ambiguity
        if (count($files) > 1) {
            $filePaths = array_map(fn ($f) => $f->getPathname(), $files);
            throw new RuntimeException(
                sprintf(
                    'Multiple YAML files found for "%s": %s',
                    $yamlFile,
                    implode(', ', $filePaths),
                ),
            );
        }

        return $this->parseFile($files[0]->getPathname());
    }

    public function loadWithPath(string $fileName, string $searchDirectory): array
    {
        $file = $this->fileSearch->findFile($searchDirectory, $fileName . '.yaml');

        if ($file === null) {
            throw new RuntimeException(
                sprintf('YAML file "%s.yaml" not found in "%s"', $fileName, $searchDirectory),
            );
        }

        return $this->parseFile($file->getPathname());
    }

    public function loadKey(string $yamlFile, string $keyToReturn): array
    {
        $content = $this->load($yamlFile);

        if (!array_key_exists($keyToReturn, $content)) {
            throw new InvalidArgumentException(
                sprintf('Key "%s" not found in YAML file "%s"', $keyToReturn, $yamlFile),
            );
        }

        if (!is_array($content[$keyToReturn])) {
            throw new InvalidArgumentException(
                sprintf('Key "%s" in YAML file "%s" is not an array', $keyToReturn, $yamlFile),
            );
        }

        return $content[$keyToReturn];
    }

    public function findAll(): array
    {
        return $this->fileSearch->findFilesByExtension($this->configPath, 'yaml');
    }

    public function findFiles(string $pattern): array
    {
        return $this->fileSearch->findFilesByPattern($this->configPath, $pattern);
    }

    private function parseFile(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new RuntimeException(sprintf('YAML file "%s" does not exist', $filePath));
        }

        try {
            $content = Yaml::parseFile($filePath);

            if (!is_array($content)) {
                throw new RuntimeException(
                    sprintf('YAML file "%s" does not contain valid array structure', $filePath),
                );
            }

            return $content;
        } catch (ParseException $e) {
            throw new RuntimeException(
                sprintf('Failed to parse YAML file "%s": %s', $filePath, $e->getMessage()),
                0,
                $e,
            );
        }
    }

    private function findYamlFiles(string $searchName): array
    {
        $files = [];

        $searchName = preg_replace('/\.(yaml|yml)$/', '', $searchName);
        $extensions = ['yaml', 'yml'];

        foreach ($extensions as $extension) {
            $filename = $searchName . '.' . $extension;
            $found = $this->fileSearch->findFilesByPattern(
                $this->configPath,
                $filename,
            );

            $files = array_merge($files, $found);
        }

        return $files;
    }

    public static function loadFile(string $yamlFile, ?string $configPath = null): array
    {
        $loader = new self(null, $configPath);
        return $loader->load($yamlFile);
    }

    public static function loadFileKey(string $yamlFile, string $key, ?string $configPath = null): array
    {
        $loader = new self(null, $configPath);
        return $loader->loadKey($yamlFile, $key);
    }
}