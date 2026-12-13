<?php

declare(strict_types=1);

class CaseElse extends SqlComponent
{
    private const SqlKeyword KEY_WORD = SqlKeyword::ELSE;

    private ?SqlExpression $result = null;
    private ?string $rawResult = null;

    public function __construct(
        mixed $result,
        ?string $method = null,
        ?EntityManagerInterface $em = null,
        ?BulkUpdateType $bulkUpdateType = null,
    ) {
        parent::__construct(null, $em);
        $this->method = $method;

        if ($bulkUpdateType === BulkUpdateType::CASE_WHEN) {
            $this->rawResult = (string) ($result[0] ?? '');
        } else {
            $this->result = new SqlExpression(
                expression: $result,
                method: $method,
                em: $em,
            );
        }
    }

    #[Override]
    public function build(): string
    {
        $parts = [self::KEY_WORD->value];
        $parts[] = $this->rawResult ?? $this->buildResultExpression();
        return implode(' ', $parts);
    }

    private function buildResultExpression(): string
    {
        $this->prepareChild($this->result);
        $this->query = $this->result->build();
        $this->mergeChildState($this->result);
        return $this->query;
    }
}