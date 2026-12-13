<?php

declare(strict_types=1);
/**
 * INSERT QUERY BUILDER - Data insertion operations.
 */
interface SqlInsertQueryBuilderInterface extends SqlQueryBuilderInterface
{
    public function insertInto(string $table): static;

    public function insert(mixed ...$data): static;

    public function into(string $table): static;

    public function values(mixed ...$data): static;

    public function columns(string|array ...$columns): static;

    public function returning(bool $returning = false, array $fields = []): static;

    public function fromSelect(SqlSelectQueryBuilderInterface $selectQuery): static;

    // INSERT-specific methods
    public function onDuplicateKeyUpdate(array $updates): static;

    public function ignore(): static;
}