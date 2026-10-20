<?php

declare(strict_types=1);

interface SearchableInterface
{
    /**
     * @return array{
     *     items: array<int, array<string, mixed>>,
     *     total: int,
     *     page: int,
     *     limit: int,
     *     hasMore: bool
     * }
     */
    public function search(int $page, int $limit, string $search): array;
}