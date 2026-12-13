<?php

declare(strict_types=1);

class ConditionGroup extends SqlQuery implements ClauseComponentInterface, OperatorAwareInterface, LogicalContainerInterface
{
    private array $conditions = [];
    private ?string $groupLink = null;
    private bool $isExplicit = false;
    private bool $negated = false;

    public function __construct(private SqlClause $clauseContext)
    {
        parent::__construct($clauseContext);
    }

    public function build(): string
    {
        if ($this->children->isEmpty()) {
            return '';
        }

        $parts = 0;
        $sqlParts = [];

        foreach ($this->children->all() as $index => $child) {
            $this->prepareChild($child);

            $built = $child->build();
            if ($built === '') {
                continue;
            }

            if ($parts > 0) {
                $sqlParts[] = $this->getLogicalOperatorForChild($child, $index);
            }
            $sqlParts[] = $built;
            $parts++;

            $this->mergeChildState($child);
        }
        if ($parts === 0) {
            return $this->query = '';
        }

        $this->query = implode(' ', $sqlParts);

        if ($this->negated) {
            return "NOT ({$this->query})";
        }

        $wrap = $this->isExplicit || ($parts > 1 && $this->isNested());
        return $wrap ? "({$this->query})" : $this->query;
    }

    public function addCondition(ConditionClause $condition): void
    {
        $this->conditions[] = $condition;
    }

    public function getSqlClause(): SqlClause
    {
        return $this->clauseContext;
    }

    public function getClauseContext(): SqlClause
    {
        return $this->clauseContext;
    }

    public function setLogicalLink(?string $link): void
    {
        $this->logicalLink = $link;
        $this->groupLink = $link;
    }

    public function isEmpty(): bool
    {
        return empty($this->conditions);
    }

    public function getConditions(): array
    {
        return $this->conditions;
    }

    public function setGroupLink(string $link): void
    {
        $this->groupLink = $link;
        $this->logicalLink = $link;
    }

    public function getGroupLink(): string
    {
        return $this->groupLink ?? 'AND';
    }

    public function getOperator(): ?SqlOperator
    {
        return null;
    }

    public function getLogicalLink(): string
    {
        return $this->groupLink ?? 'AND';
    }

    public function hasOrOperators(): bool
    {
        foreach ($this->children->all() as $child) {
            if ($child instanceof ConditionClause && $child->getLogicalLink() === 'OR') {
                return true;
            }
            if ($child instanceof ConditionGroup && $child->hasOrOperators()) {
                return true;
            }
        }
        return false;
    }

    public function toggleNegation(): void
    {
        $this->negated = !$this->negated;
    }

    public function getLastCondition(): ?ConditionClause
    {
        return !empty($this->conditions) ? end($this->conditions) : null;
    }

    public function getFirstCondition(): ?ConditionClause
    {
        return !empty($this->conditions) ? $this->conditions[0] : null;
    }

    /**
     * @param bool $isExplicit
     *
     * @return ConditionGroup
     */
    public function setIsExplicit(bool $isExplicit): ConditionGroup
    {
        $this->isExplicit = $isExplicit;

        return $this;
    }

    private function isNested(): bool
    {
        $parent = $this->getParent();

        if ($parent instanceof ConditionGroup) {
            return true;
        }

        if ($parent instanceof SqlQuery) {
            $operands = 0;

            foreach ($parent->getChildren()->all() as $sibling) {
                if ($sibling instanceof ConditionGroup || $sibling instanceof ConditionClause) {
                    $operands++;
                }
            }
            return $operands > 1;
        }

        return false;
    }

    private function getLogicalOperatorForChild(ClauseComponentInterface $child, int $index): string
    {
        if ($child instanceof ConditionClause) {
            return $child->getLogicalLink();
        }

        if ($child instanceof ConditionGroup) {
            return $child->getGroupLink();
        }

        // Default to AND for safety
        return 'AND';
    }
}