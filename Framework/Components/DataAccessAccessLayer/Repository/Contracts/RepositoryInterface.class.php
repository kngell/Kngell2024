<?php

declare(strict_types=1);

interface RepositoryInterface
{
    public function create(array $returning = []): void;

    public function update(
        null|string|Closure $table = null,
        array $conditions = [],
        array $returning = [],
    ): void;

    public function conditionalUpdate(
        null|string|Closure $table = null,
        array|Entity|CollectionInterface $data = [],
        array $conditions = [],
        array $returning = [],
    ): void;

    public function bulkUpdate(
        null|string|Closure $table = null,
        mixed $data = null,
        array $conditions = [],
        ?BulkUpdateType $type = null,
        array $returning = [],
    ): void;

    public function delete(array $conditions = []): void;

    public function findByID(int $id): void;

    public function findByIds(array $conditions = [], ?int $limit = null, ?int $offset = null, ?string $keyField = null): void;

    public function findLockForUpdate(array $conditions = [], ?int $limit = null, ?int $offset = null, array $columns = []): void;

    public function fetchIds(array $conditions = [], ?int $limit = null, ?int $offset = null, ?string $keyField = null): void;

    public function findAll(array $conditions = [], ?int $limit = null, ?int $offset = null, array $columns = []): void;

    public function findBy(array $conditions = [], ?int $limit = null, ?int $offset = null, array $columns = []): void;

    public function findOneBy(array $conditions = [], array $columns = []): void;

    public function showColumns(string $tableName): void;

    public function count(array $conditions): void;
}