<?php

declare(strict_types=1);
/**
 * BASE INTERFACE - Common methods for all query types.
 */
interface SqlQueryBuilderInterface
{
    public function build(): string;

    public function execute(): null|QueryResult;

    public function getStatement(): ?SqlStatement;

    public function setParent(?SqlComponent $parent): static;
}