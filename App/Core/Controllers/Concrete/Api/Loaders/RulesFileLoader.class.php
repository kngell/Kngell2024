<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

final class RulesFileLoader implements RulesFileLoaderInterface
{
    private const string DEFAULT_SEARCH_DIRECTORY =
        APP . 'Core' . DS . 'Domain' . DS . 'Validation' . DS . 'Rules' . DS . 'General' . DS;

    public function __construct(
        private readonly FileSearchInterface $file,
        private readonly string $searchDirectory = self::DEFAULT_SEARCH_DIRECTORY,
    ) {
    }

    public function load(string $rulesFileName): array
    {
        $fileName = $rulesFileName . '.yaml';

        try {
            $fileInfo = $this->file->findFile($this->searchDirectory, $fileName);
        } catch (AmbiguousFileException $e) {
            throw ValidationException::rulesFileAmbiguous($rulesFileName, $e);
        }

        if ($fileInfo === null) {
            throw ValidationException::rulesFileNotFound($rulesFileName);
        }

        $path = $fileInfo->getPathname();

        try {
            $raw = Yaml::parseFile($path);
        } catch (ParseException $e) {
            throw ValidationException::invalidRulesFormat($rulesFileName, $e);
        }

        if (!is_array($raw)) {
            throw ValidationException::invalidRulesFormat($rulesFileName);
        }

        return ['path' => $path, 'data' => $raw];
    }
}