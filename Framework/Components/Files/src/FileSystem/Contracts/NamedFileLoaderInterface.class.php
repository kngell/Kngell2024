<?php

declare(strict_types=1);
interface NamedFileLoaderInterface
{
    /**
     * @return array{ path: string, data: array }
     */
    public function load(string $fileName): array;
}