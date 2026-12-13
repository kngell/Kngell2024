<?php

declare(strict_types=1);

class ConditionGroupBuilder
{
    /** @var SqlComponent[] flat operands, each carrying its base link */
    private array $operands = [];

    private ?CollectionInterface $folded = null;

    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function addCondition(string $method, array $conditions, array $onData = []): void
    {
        if (!empty($onData['method'])) {
            $method = $onData['method'];
        }

        $element = $this->createConditionElement($method, $conditions, $onData);
        if ($element === null) {
            return;
        }

        $isFirst = $this->operands === [];
        $element->setLogicalLink($this->getLogicalLinkFromMethod($method, $isFirst));
        $this->operands[] = $element;
        $this->folded = null;
    }

    public function getGroupedElements(): CollectionInterface
    {
        if ($this->folded === null) {
            $this->folded = $this->foldOperands();
        }
        return $this->folded;
    }

    public function getGroupLink(int $groupIndex): string
    {
        return 'AND';
    }

    // =========================================================
    // PHASE 1 — element creation (unchanged behaviour)
    // =========================================================

    private function createConditionElement(string $method, array $conditions, array $onData = []): ?SqlComponent
    {
        if (!empty($onData['method'])) {
            $method = $onData['method'];
        }

        // The operands are the inner condition list; the wrapper (onData) carries metadata.
        $operands = $onData !== [] ? ($onData['onConditions'] ?? $conditions) : $conditions;

        // Route based on the operands, not the wrapper.
        if (!$this->containsClosure($operands)) {
            return $this->createStandardCondition($method, $operands, $onData);
        }

        return $this->hasRegularConditions($operands)
            ? $this->handleMixedClosureCondition($method, $operands)
            : $this->processPureClosure($operands, $method);
    }

    private function createStandardCondition(string $method, array $operands, array $onData): ConditionClause
    {
        // ConditionClause needs the wrapper for on* methods (it reads onConditions/fromTable/toTable).
        // For non-on* methods, $operands is already the raw conditions array.
        $clauseConditions = !empty($onData) ? $onData : $operands;

        $clause = new ConditionClause($clauseConditions, $method, $this->em);

        if (isset($onData['joinContext'])) {
            $clause->setJoinContext($onData['joinContext']);
        }

        return $clause;
    }

    // =========================================================
    // PHASE 2 — precedence fold
    // =========================================================

    private function foldOperands(): CollectionInterface
    {
        $collection = new Collection();

        $operands = array_map(
            static fn (SqlComponent $operand): SqlComponent => clone $operand,
            $this->operands,
        );
        [$head, $onLink, $tail] = $this->splitOnBoundary($operands);

        if ($head !== null) {
            $collection->add($head);
        }

        $folded = $this->precedenceFold($tail);

        if ($folded !== null) {
            if ($onLink !== null) {
                $folded->setLogicalLink($onLink);

                // ON-scope clarity: wrap only when the top level is not a pure AND chain.
                if ($folded instanceof ConditionGroup && $this->hasNonAndTopLevelLink($folded)) {
                    $folded->setIsExplicit(true);
                }
            }
            $collection->add($folded);
        }

        return $collection;
    }

    /**
     * True when any child of the group is linked by something other than AND
     * (OR / XOR / OR NOT / XOR NOT ...). A pure AND chain needs no scope parens.
     */
    private function hasNonAndTopLevelLink(ConditionGroup $group): bool
    {
        $children = $group->getChildren()->all();
        if (count($children) < 2) {
            return false;   // single child -> no ambiguity, no parens
        }

        foreach (array_slice($children, 1) as $child) {  // first child's link is ignored
            $link = $child->getLogicalLink();
            $base = SqlConditionLink::tryFrom($link)?->base();
            if ($base !== SqlConditionLink::AND) {
                return true;
            }
        }
        return false;
    }

    /**
     * Splits the flat operand list at the first ON / ON_NOT connector.
     *
     * - $head : operands before the join boundary (e.g. a WHERE-scope first element), or null
     * - $onLink : the join connector ('ON' | 'ON_NOT'), or null when there is no boundary
     * - $tail : operands belonging to the ON payload
     *
     * The first operand of the whole list is special: its link is ignored by the
     * renderer, and when it *is* the ON operand it becomes $head instead of the payload.
     *
     * @return array{0: ?SqlComponent, 1: ?string, 2: SqlComponent[]}
     */
    private function splitOnBoundary(array $operands): array
    {
        if (empty($operands)) {
            return [null, null, []];
        }

        $firstLink = $operands[0]->getLogicalLink();

        // Join chains: the FIRST operand is the join boundary; every subsequent
        // operand is a logical connector (AND/OR/XOR ± NOT on the element).
        if ($this->isJoinConnective($firstLink)) {
            $payload = $operands;
            $payload[0]->setLogicalLink('AND');
            return [null, $firstLink, $payload];
        }
        return [null, null, $operands];
    }

    private function isJoinConnective(string $link): bool
    {
        $conn = SqlConditionLink::tryFrom($link);
        return $conn !== null && $conn->isJoinConnective();
    }

    private function precedenceFold(array $operands): ?SqlComponent
    {
        if (empty($operands)) {
            return null;
        }
        if (count($operands) === 1) {
            return $operands[0];
        }

        /** @var list<array{element: SqlComponent, link: string}> $stack */
        $stack = [];

        foreach (array_values($operands) as $i => $op) {
            $link = $i === 0 ? 'AND' : $op->getLogicalLink();
            $prec = $this->precedenceOf($link);

            $op->setLogicalLink($link);

            while (count($stack) >= 2
                && $this->precedenceOf($stack[count($stack) - 1]['link']) >= $prec
            ) {
                $right = array_pop($stack);
                $left = array_pop($stack);
                $stack[] = [
                    'element' => $this->makeGroup($left['element'], $left['link'], $right['element'], $right['link']),
                    'link' => $left['link'],
                ];
            }

            $stack[] = ['element' => $op, 'link' => $link];
        }

        while (count($stack) > 1) {
            $right = array_pop($stack);
            $left = array_pop($stack);
            $stack[] = [
                'element' => $this->makeGroup($left['element'], $left['link'], $right['element'], $right['link']),
                'link' => $left['link'],
            ];
        }

        return $stack[0]['element'];
    }

    private function makeGroup(
        SqlComponent $left,
        string $leftLink,
        SqlComponent $right,
        string $rightLink,
    ): ConditionGroup {
        $group = new ConditionGroup(SqlClause::WHERE);
        $group->setLogicalLink($leftLink);

        // Inside a group the first child's link is ignored -> force AND
        $left->setLogicalLink('AND');
        $right->setLogicalLink($rightLink);

        $group->add($left);
        $group->add($right);

        return $group;
    }

    private function precedenceOf(string $link): int
    {
        $base = SqlConditionLink::tryFrom($link)?->base();

        return match ($base) {
            SqlConditionLink::AND => SqlOperator::AND->getPrecedence(),
            SqlConditionLink::XOR => SqlOperator::XOR->getPrecedence(),
            SqlConditionLink::OR => SqlOperator::OR->getPrecedence(),
            default => 0,
        };
    }

    // =========================================================
    // Closure handling (unchanged)
    // =========================================================

    private function handleMixedClosureCondition(string $method, array $conditions): ConditionGroup
    {
        $clause = SqlBuilderMethodRegistry::isHavingMethod($method)
            ? SqlClause::HAVING
            : SqlClause::WHERE;
        $mixedGroup = new ConditionGroup($clause);
        $mixedGroup->setIsExplicit(true);
        $mixedGroup->setLogicalLink($this->getLogicalLinkFromMethod($method));

        [$regularConditions, $closures] = $this->separateConditions($conditions);

        if (!empty($regularConditions)) {
            $regularCondition = new ConditionClause($regularConditions, $method, $this->em);
            $regularCondition->setLogicalLink('AND');
            $mixedGroup->add($regularCondition);
        }

        foreach ($closures as $closure) {
            $closureElement = $this->processSingleClosure($closure, $method, false);
            if ($closureElement !== null) {
                $closureElement->setLogicalLink('AND');
                $mixedGroup->add($closureElement);
            }
        }

        $this->applyNegation($mixedGroup, $method);

        return $mixedGroup;
    }

    private function processPureClosure(array $conditions, string $method): ?SqlComponent
    {
        $nestedElements = $this->processClosuresToElements(
            $conditions,
            SqlBuilderMethodRegistry::isHavingMethod($method),
        );

        return $this->wrapNestedElements($nestedElements, $method);
    }

    private function processSingleClosure(
        Closure $closure,
        string $method,
        bool $applyOuterNegation = true,
    ): ?SqlComponent
    {
        $nestedQuery = new SqlSelectQuery($this->em);
        $closure($nestedQuery);
        $having = SqlBuilderMethodRegistry::isHavingMethod($method);
        $nestedConditions = $having
            ? $nestedQuery->getHavingConditions()
            : $nestedQuery->getWhereConditions();

        if (empty($nestedConditions)) {
            return null;
        }

        $nestedBuilder = new ConditionGroupBuilder($this->em);
        foreach ($nestedConditions as $nestedConditionData) {
            $nestedBuilder->addCondition(
                $nestedConditionData['method'],
                $nestedConditionData['conditions'],
            );
        }

        return $this->wrapNestedElements(
            $nestedBuilder->getGroupedElements(),
            $method,
            $applyOuterNegation,
        );
    }

    private function wrapNestedElements(
        CollectionInterface $elements,
        string $method,
        bool $applyOuterNegation = true,
    ): ?SqlComponent
    {
        if ($elements->isEmpty()) {
            return null;
        }

        if ($elements->size() === 1) {
            $element = $elements->first();
        } else {
            $element = new ConditionGroup(
                SqlBuilderMethodRegistry::isHavingMethod($method)
                    ? SqlClause::HAVING
                    : SqlClause::WHERE,
            );
            foreach ($elements->all() as $nested) {
                $element->add($nested);
            }
        }

        $element->setLogicalLink($this->getLogicalLinkFromMethod($method));
        if ($applyOuterNegation) {
            $this->applyNegation($element, $method);
        }

        return $element;
    }

    private function applyNegation(SqlComponent $element, string $method): void
    {
        if (SqlBuilderMethodRegistry::getConnector($method)->isNegated()
            && method_exists($element, 'toggleNegation')) {
            $element->toggleNegation();
        }
    }

    private function processClosuresToElements(array $conditions, bool $having = false): CollectionInterface
    {
        $nestedBuilder = new ConditionGroupBuilder($this->em);

        foreach ($conditions as $condition) {
            if ($condition instanceof Closure) {
                $nestedQuery = new SqlSelectQuery($this->em);
                $condition($nestedQuery);
                $nestedConditions = $having
                    ? $nestedQuery->getHavingConditions()
                    : $nestedQuery->getWhereConditions();

                foreach ($nestedConditions ?? [] as $nestedConditionData) {
                    $data = $nestedConditionData['conditions'] ?? null;
                    $method = $nestedConditionData['method'] ?? null;
                    if (!empty($data) && !empty($method)) {
                        $nestedBuilder->addCondition($method, $data);
                    }
                }
            }
        }

        return $nestedBuilder->getGroupedElements();
    }

    private function containsClosure(array $conditions): bool
    {
        foreach ($conditions as $condition) {
            if ($condition instanceof Closure) {
                return true;
            }
        }
        return false;
    }

    private function separateConditions(array $conditions): array
    {
        $regularConditions = [];
        $closures = [];

        foreach ($conditions as $condition) {
            if ($condition instanceof Closure) {
                $closures[] = $condition;
            } else {
                $regularConditions[] = $condition;
            }
        }

        return [$regularConditions, $closures];
    }

    private function hasRegularConditions(array $conditions): bool
    {
        foreach ($conditions as $condition) {
            if (!$condition instanceof Closure) {
                return true;
            }
        }
        return false;
    }

    // =========================================================
    // Link resolution (ON / ON_NOT preserved as boundary)
    // =========================================================

    private function getLogicalLinkFromMethod(string $method, bool $isFirst = false): string
    {
        $link = SqlBuilderMethodRegistry::getLogicalLink($method) ?? SqlConditionLink::AND;
        if ($link->isJoinConnective()) {
            return $isFirst ? $link->name : $link->asChained()->base()->name;
        }
        return $link->base()->name;
    }
}
