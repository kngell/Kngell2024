<?php

declare(strict_types=1);

class CaseExpressionBlock extends SqlQuery
{
    private const SqlKeyword KEY_WORD = SqlKeyword::CASE;

    private bool $hasCase = false;
    private bool $pendingWhen = false;
    private bool $hasElse = false;
    private int $whenThenCount = 0;
    private ?string $endAs = null;

    public function __construct(
        private array $caseMap,
        array $queryFlow,
        ?SqlStatement $parentStatement = null,
        ?EntityManagerInterface $em = null,
    ) {
        parent::__construct(null, $parentStatement, $em);
        $this->queryFlow = $queryFlow;
        $this->initialize();
        $this->initializeComponents();
        $this->initializeWithDependencies(
            $em?->getTableAliasHelper(),
            $this->getState(),
            $this->customAlias,
            $this->queryMap,
        );
    }

    public function build(): string
    {
        $this->validateCaseBlock();

        $parts = [];
        if (isset($this->caseMap['case'])) {
            $parts[] = self::KEY_WORD->value;
        }

        $childrenSql = parent::build();
        if ($childrenSql) {
            $parts[] = $childrenSql;
        }

        if (isset($this->caseMap['case'])) {
            $end = SqlKeyword::END->value;
            if ($this->endAs !== null) {
                $end .= ' AS ' . $this->endAs;
            }
            $parts[] = $end;
        }

        $this->query = implode(' ', array_filter($parts));
        return $this->query;
    }

    protected function validateQueryFlow(): void
    {
        $flow = $this->queryFlow;
        $whenIndex = array_search('when', $flow, true);
        $thenIndex = array_search('then', $flow, true);

        if ($whenIndex !== false && $thenIndex !== false && $whenIndex > $thenIndex) {
            throw new QueryBuildException('WHEN must come before THEN');
        }
    }

    private function initialize(): void
    {
        $this->validateQueryFlow();
        $this->buildCaseElements();
    }

    private function buildCaseElements(): void
    {
        foreach ($this->caseMap as $key => $value) {
            if ($key === 'case') {
                $this->buildCase($value);
            }
            if ($key === 'when_then') {
                foreach ($value as $whenThen) {
                    $this->buildWhenThen($whenThen);
                }
            }
            if ($key === 'else') {
                $this->buildElse($value);
            }
            if ($key === 'end') {
                $this->buildEnd($value);
            }
        }
    }

    private function buildCase(mixed $expression): void
    {
        if ($this->hasCase) {
            throw new QueryBuildException('CASE can only be called once');
        }
        if ($expression !== null && $expression !== '') {
            $this->add(new SqlExpression(
                expression: $expression,
                method: __FUNCTION__,
                em: $this->em,
            ));
        }
        $this->hasCase = true;
    }

    private function buildWhenThen(array $whenThen): void
    {
        $conditions = $whenThen['when'] ?? [];
        $result = $whenThen['then'] ?? null;
        $strategy = $whenThen['bulk_strategy'] ?? null;

        if (empty($conditions)) {
            throw new QueryBuildException('WHEN clause has no conditions');
        }

        $conditionBuilder = new ConditionBuilderHelper($this->em, $conditions);
        $whenThenComponent = new CaseWhenThen(
            builder: $conditionBuilder->getBuilder(),
            result: $result,
            em: $this->em,
            bulkUpdateType: $strategy,
        );

        $this->add($whenThenComponent);
        $this->whenThenCount++;
        $this->pendingWhen = false;
    }

    private function buildElse(array $elseEntry): void
    {
        if ($this->pendingWhen) {
            throw new QueryBuildException('Missing THEN before ELSE');
        }
        if ($this->hasElse) {
            throw new QueryBuildException('ELSE can only be called once');
        }

        $else = new CaseElse(
            result: $elseEntry['expression'],
            em: $this->em,
            bulkUpdateType: $elseEntry['bulk_strategy'] ?? null,
        );

        $this->add($else);
        $this->hasElse = true;
    }

    private function buildEnd(?string $as = null): void
    {
        $this->endAs = $as;
    }

    private function validateCaseBlock(): void
    {
        if ($this->pendingWhen) {
            throw new QueryBuildException('WHEN clause without matching THEN');
        }
    }
}