<?php

declare(strict_types=1);

final class PaginatedAdapter extends AbstractPaginatedAdapter
{
    public function __construct(
        private readonly EntityMeta $meta,
        Model $model,
        array $filters = [],
        private readonly ?EntityVariantInterface $variant = null,
    ) {
        if ($meta->adapter === null) {
            throw new InvalidArgumentException(sprintf(
                'Entity %s has no adapter configuration in YAML',
                $meta->key->name,
            ));
        }

        $this->searchFields = $meta->adapter->searchFields;
        parent::__construct($model, $filters, $meta->adapter->sort);
    }

    public function getEntityClass(): string
    {
        return $this->meta->entityClass;
    }

    protected function buildConditions(): array
    {
        $conditions = parent::buildConditions();

        foreach ($this->meta->adapter->extraConditions as $spec) {
            $this->applyCondition($conditions, $spec);
        }

        return $conditions;
    }

    private function applyCondition(array &$conditions, array $spec): void
    {
        $column = $spec['column'];
        $op = $spec['op'];
        $value = $this->interpolate($spec['value'] ?? null);

        switch ($op) {
            case 'is_null':
                $conditions = array_merge($conditions, [$column . ' IS NULL']);
                break;
            case 'not_null':
                $conditions = array_merge($conditions, [$column . ' IS NOT NULL']);
                break;
            case 'eq':
                $conditions = array_merge($conditions, [$column, $value]);
                break;
            case 'neq':
                $conditions = array_merge($conditions, [$column, ' !=', $value]);
                break;
            case 'lt':
                $conditions = array_merge($conditions, [$column, ' <', $value]);
                break;
            case 'gt':
                $conditions = array_merge($conditions, [$column, ' >', $value]);
                break;
            case 'lte':
                $conditions = array_merge($conditions, [$column, ' <=', $value]);
                break;
            case 'gte':
                $conditions = array_merge($conditions, [$column, ' >=', $value]);
                break;
            default:
                throw new InvalidArgumentException(
                    sprintf('Unsupported adapter condition op: %s', $op),
                );
        }
    }

    private function interpolate(mixed $value): mixed
    {
        if (!is_string($value) || $this->variant === null) {
            return $value;
        }
        return str_replace('{variant}', $this->variant->value(), $value);
    }
}