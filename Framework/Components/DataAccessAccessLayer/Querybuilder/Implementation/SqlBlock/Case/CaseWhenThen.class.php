<?php

declare(strict_types=1);

class CaseWhenThen extends SqlExpression
{
    private array $conditionComponents = [];
    private ?SqlExpression $result = null;
    private ?string $rawResult = null;

    public function __construct(
        ConditionGroupBuilder $builder,
        mixed $result,
        ?string $resultMethod = null,
        ?EntityManagerInterface $em = null,
        ?BulkUpdateType $bulkUpdateType = null,
    ) {
        parent::__construct($em);
        $this->method = $resultMethod;

        foreach ($builder->getGroupedElements()->all() as $element) {
            $this->conditionComponents[] = $element;
        }

        if ($bulkUpdateType === BulkUpdateType::CASE_WHEN) {
            // Pre-rendered placeholder string, emitted verbatim (no SqlExpression
            // quoting, no parameter registration — that already happened upstream).
            $this->rawResult = (string) ($result[0] ?? '');
        } else {
            $this->result = new SqlExpression($result, $resultMethod, $em);
        }
    }

    #[Override]
    public function build(): string
    {
        $parts = ['WHEN'];
        $parts[] = '(' . $this->buildConditions() . ')';
        $parts[] = 'THEN';
        $parts[] = $this->rawResult ?? $this->buildResultExpression();

        return implode(' ', $parts);
    }

    private function buildConditions(): string
    {
        $sqlParts = [];
        $previousComponent = null;

        foreach ($this->conditionComponents as $component) {
            $this->prepareChild($component);

            if ($previousComponent !== null && method_exists($component, 'getLogicalLink')) {
                $link = $component->getLogicalLink();
                if ($link) {
                    $sqlParts[] = $link;
                }
            }

            $sqlParts[] = $component->build();
            $this->mergeChildState($component);
            $previousComponent = $component;
        }

        return implode(' ', $sqlParts);
    }

    private function buildResultExpression(): string
    {
        $this->prepareChild($this->result);
        $sql = $this->result->build();
        $this->mergeChildState($this->result);
        return $sql;
    }
}