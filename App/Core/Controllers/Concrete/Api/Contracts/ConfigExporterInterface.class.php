<?php

declare(strict_types=1);
interface ConfigExporterInterface
{
    public function exportForClient(string $source, array $options = []): array;

    public function clearCache(string $source): bool;
}