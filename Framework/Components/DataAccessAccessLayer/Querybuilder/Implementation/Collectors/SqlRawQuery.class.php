<?php

declare(strict_types=1);

class SqlRawQuery extends SqlQuery implements SqlRawQueryBuilderInterface
{
    public function __construct(
        EntityManagerInterface $em,
    ) {
        parent::__construct(null, null, $em);
        $this->initializeWithDependencies($em->getTableAliasHelper(), $this->getState());
        // $this->initializeComponents();
    }

    #[Override]
    public function build(): string
    {
        $this->add($this);

        return parent::build();
    }

    public function raw(string $sql): static
    {
        $this->query = $sql;
        return $this;
    }
}