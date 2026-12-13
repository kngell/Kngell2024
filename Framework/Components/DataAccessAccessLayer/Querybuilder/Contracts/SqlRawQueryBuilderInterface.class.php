<?php

declare(strict_types=1);

interface SqlRawQueryBuilderInterface extends SqlQueryBuilderInterface
{
    public function raw(string $sql): static;
}