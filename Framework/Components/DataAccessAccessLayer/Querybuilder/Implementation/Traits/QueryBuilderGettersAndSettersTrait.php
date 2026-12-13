<?php

declare(strict_types=1);

trait QueryBuilderGettersAndSettersTrait
{
    public function getParent(): ?SqlComponent
    {
        return $this->parent;
    }

    public function setParent(?SqlComponent $parent): static
    {
        $this->parent = $parent;
        return $this;
    }

    public function getQuery(): string
    {
        return $this->query;
    }

    public function setQuery(string $query): static
    {
        $this->query = $query;
        return $this;
    }

    public function getMethod(): ?string
    {
        return $this->method;
    }

    public function setMethod(string $method): static
    {
        $this->method = $method;
        return $this;
    }

    public function getJoinContext(): ?string
    {
        return $this->joinContext;
    }

    public function setJoinContext(?string $joinContext): static
    {
        // NOTE: this mutates the state object, which may be shared with the parent.
        $this->state->joinContext = $joinContext;
        $this->joinContext = $joinContext;
        return $this;
    }

    public function setContext(?StatementType $context): static
    {
        $this->context = $context;
        return $this;
    }

    public function getContext(): ?StatementType
    {
        return $this->context;
    }

    public function getTable(): null|string|Closure
    {
        return $this->table;
    }

    public function setTable(string|Closure $table): static
    {
        $this->table = $table;
        return $this;
    }

    public function getCustomAlias(): ?string
    {
        return $this->customAlias;
    }

    public function setCustomAlias(?string $customAlias): static
    {
        $this->customAlias = $customAlias;
        return $this;
    }

    public function getHelper(): ?TablesAliasHelper
    {
        return $this->helper;
    }

    public function setHelper(TablesAliasHelper $helper): static
    {
        $this->helper = $helper;
        return $this;
    }

    public function getChildren(): CollectionInterface
    {
        return $this->children;
    }

    public function setStatement(?SqlStatement $sqlStatement): static
    {
        $this->sqlStatement = $sqlStatement;
        return $this;
    }

    public function getStatement(): ?SqlStatement
    {
        return $this->sqlStatement;
    }
}