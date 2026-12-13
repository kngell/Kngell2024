<?php

declare(strict_types=1);

final readonly class EntityAdapterMeta
{
    /**
     * @param array<string, 'ASC'|'DESC'> $sort
     * @param string[] $searchFields
     * @param list<array{column: string, op: string, value: mixed}> $extraConditions
     */
    public function __construct(
        public array $sort,
        public array $searchFields,
        public array $extraConditions,
    ) {
    }
}