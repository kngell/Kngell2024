<?php

declare(strict_types=1);

interface RulesFileLoaderInterface
{
    /**
     * Resolve a rules file by name, parse it, and return the resolved
     * path alongside the parsed contents.
     *
     * The returned `path` is an absolute filesystem path. Consumers use it
     * for mtime-based cache invalidation and for logging; the `data` is the
     * parsed YAML as an associative array.
     *
     *
     * @throws ValidationException when the rules file cannot be found,
     *                             is ambiguous, or cannot be parsed.
     *
     * @return array{ path: string, data: array }
     */
    public function load(string $rulesFileName): array;
}