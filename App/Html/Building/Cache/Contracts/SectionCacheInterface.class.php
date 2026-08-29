<?php

declare(strict_types=1);

interface SectionCacheInterface
{
    public function get(string $identifier, array $context = []): mixed;

    public function set(string $identifier, mixed $data, array $context = [], ?int $ttl = null): bool;

    public function getMultiple(array $identifiers, array $context = []): array;

    public function setMultiple(array $items, array $context = [], ?int $ttl = null): bool;

    public function delete(string $identifier, array $context = []): bool;

    public function deletePattern(string $pattern, array $context = []): bool;

    public function clear(): bool;
}
