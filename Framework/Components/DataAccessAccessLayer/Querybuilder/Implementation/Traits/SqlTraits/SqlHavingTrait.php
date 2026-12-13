<?php

declare(strict_types=1);

trait SqlHavingTrait
{
    protected array $havingConditions = [];

    public function having(mixed ...$conditions): static
    {
        $this->ensureFromExists();

        $innerMethod = $conditions['innerMethod'] ?? __FUNCTION__;
        $innerData = $conditions['innerData'] ?? $conditions;

        $standardized = $this->standardize($innerMethod, $innerData); // SqlWhereConditionTrait (same class)
        if (empty($standardized)) {
            return $this;
        }

        $this->havingConditions[] = ['method' => $innerMethod, 'conditions' => $standardized];
        $this->queryFlow[] = 'having';

        return $this;
    }

    public function andHaving(mixed ...$conditions): static
    {
        return $this->having(...['innerData' => $conditions, 'innerMethod' => __FUNCTION__]);
    }

    public function orHaving(mixed ...$conditions): static
    {
        return $this->having(...['innerData' => $conditions, 'innerMethod' => __FUNCTION__]);
    }

    public function xorHaving(mixed ...$conditions): static
    {
        return $this->having(...['innerData' => $conditions, 'innerMethod' => __FUNCTION__]);
    }

    public function havingNot(mixed ...$conditions): static
    {
        return $this->having(...['innerData' => $conditions, 'innerMethod' => __FUNCTION__]);
    }

    public function andHavingNot(mixed ...$conditions): static
    {
        return $this->having(...['innerData' => $conditions, 'innerMethod' => __FUNCTION__]);
    }

    public function orHavingNot(mixed ...$conditions): static
    {
        return $this->having(...['innerData' => $conditions, 'innerMethod' => __FUNCTION__]);
    }

    public function xorHavingNot(mixed ...$conditions): static
    {
        return $this->having(...['innerData' => $conditions, 'innerMethod' => __FUNCTION__]);
    }

    public function getHavingConditions(): array
    {
        return $this->havingConditions;
    }
}