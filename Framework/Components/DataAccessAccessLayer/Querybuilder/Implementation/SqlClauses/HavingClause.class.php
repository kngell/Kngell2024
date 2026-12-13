<?php

declare(strict_types=1);

/**
 * Renders the HAVING fragment (without the keyword): SqlQuery::build() emits `HAVING`
 * itself because getSqlClause() returns SqlClause::HAVING (same pattern as GroupByClause).
 *
 * Conditions are the entries stored by SqlHavingTrait::having() and its variants
 * (['method' => ..., 'conditions' => ...]). They go through the same builder as WHERE
 * (ConditionBuilderHelper -> ConditionGroupBuilder -> ConditionClause -> WhereRule), and a root
 * ConditionGroup renders them with their connectors, because SqlQuery only writes connectors
 * between WHERE conditions.
 */
class HavingClause extends SqlComponent implements RegularClauseComponentInterface
{
    private const SqlClause CLAUSE = SqlClause::HAVING;

    public function __construct(
        EntityManagerInterface $em,
        private array $havingConditions,
    ) {
        parent::__construct(em: $em);
    }

    public function build(): string
    {
        $this->children->clear(); // build() may run more than once

        if ($this->havingConditions === []) {
            return $this->query = '';
        }

        $elements = (new ConditionBuilderHelper($this->em, $this->havingConditions))
            ->getBuilder()
            ->getGroupedElements();

        if ($elements->isEmpty()) {
            return $this->query = '';
        }

        // The root group has no parent condition group and no sibling operands, so it is never
        // wrapped in parentheses; nested OR / closure groups are.
        $root = new ConditionGroup(SqlClause::HAVING);
        foreach ($elements->all() as $element) {
            $root->add($element);
        }

        $this->children->add($root);
        $root->setParent($this);

        $this->prepareChild($root);
        $sql = $root->build();
        $this->mergeChildState($root);

        return $this->query = $sql;
    }

    public function getSqlClause(): SqlClause
    {
        return self::CLAUSE;
    }
}