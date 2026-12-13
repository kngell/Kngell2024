<?php

declare(strict_types=1);

final class ModelQueryPayload
{
    private array $normalizedConditions = [];
    private array $orderBy = [];
    private ?int $limit = null;
    private ?int $offset = null;
    private int $page = 1;
    private int $perPage = 10;
    private ?string $deleteOption = null;
    private ?DateTimeImmutable $archivedAt = null;
    private array $with = [];
    private array $select = [];
    private ?string $keyField = null;
    private bool $hasPagination = false;
    private ModelConditionNormalizer $normalizer;

    public function __construct(
        private Entity $prototype,
        mixed $conditions,
    ) {
        $params = is_array($conditions) ? $conditions : [$conditions];

        $this->normalizer = new ModelConditionNormalizer($prototype);
        $result = $this->normalizer->normalize($params);

        $this->normalizedConditions = $result['conditions'];
        $this->processModifiers($result['modifiers']);
    }

    // ─── Accessors ─────────────────────────────────────────────

    public function getConditions(): array
    {
        return $this->normalizedConditions;
    }

    public function hasConditions(): bool
    {
        return $this->normalizedConditions !== [];
    }

    public function getOrderBy(): array
    {
        return $this->orderBy;
    }

    public function getLimit(): ?int
    {
        return $this->limit;
    }

    public function getOffset(): ?int
    {
        return $this->offset;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    public function getCalculatedOffset(): int
    {
        return max(0, ($this->page - 1) * $this->perPage);
    }

    public function getDeleteOption(): ?string
    {
        return $this->deleteOption;
    }

    public function isSoftDelete(): ?bool
    {
        return DeleteOption::fromString($this->deleteOption)?->isSoft();
    }

    public function getArchivedAt(): ?DateTimeImmutable
    {
        return $this->archivedAt;
    }

    public function getWith(): array
    {
        return $this->with;
    }

    public function getSelect(): array
    {
        return $this->select;
    }

    public function getKeyField(): ?string
    {
        return $this->keyField;
    }

    public function hasPagination(): bool
    {
        return $this->hasPagination;
    }

    // ─── Modifier interpretation (query-specific) ──────────────

    private function processModifiers(array $modifiers): void
    {
        foreach ($modifiers as $key => $value) {
            switch (strtoupper($key)) {
                case 'ORDER_BY':
                case 'ORDER':
                case 'ORDER BY':
                case 'SORT':
                    $this->orderBy = $this->normalizeOrderBy($value);
                    break;
                case 'LIMIT':
                    $this->limit = (int) $value;
                    break;
                case 'OFFSET':
                    $this->offset = (int) $value;
                    break;
                case 'PAGE':
                    $this->hasPagination = true;
                    $this->page = max(1, (int) $value);
                    break;
                case 'PERPAGE':
                case 'PER_PAGE':
                case 'PER PAGE':
                    $this->hasPagination = true;
                    if ($value !== null) {
                        $this->perPage = max(1, (int) $value);
                    }
                    break;
                case 'WITH':
                case 'EAGER':
                    $this->with = is_array($value) ? $value : [$value];
                    break;
                case 'SELECT':
                case 'COLUMNS':
                    $this->select = is_array($value) ? $value : [$value];
                    break;
                case 'KEYFIELD':
                case 'KEY_FIELD':
                    $this->keyField = (string) $value;
                    break;
            }
        }

        $deleteOption = $this->normalizer->extractDeleteOption($modifiers);
        if ($deleteOption !== null) {
            $this->deleteOption = $deleteOption;
        }
        $archivedAt = $this->normalizer->extractArchivedAt($modifiers);
        if ($archivedAt !== null) {
            $this->archivedAt = $archivedAt;
        }
    }

    private function normalizeOrderBy(mixed $value): array
    {
        if (is_string($value)) {
            $parts = explode(' ', trim($value));
            $field = $parts[0];
            $direction = strtoupper($parts[1] ?? 'ASC');
            return [$field => $direction === 'DESC' ? 'DESC' : 'ASC'];
        }

        if (is_array($value)) {
            $orderBy = [];
            foreach ($value as $field => $direction) {
                if (is_int($field)) {
                    $parts = explode(' ', trim($direction));
                    $field = $parts[0];
                    $dir = strtoupper($parts[1] ?? 'ASC');
                    $orderBy[$field] = $dir === 'DESC' ? 'DESC' : 'ASC';
                } else {
                    $orderBy[$field] = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
                }
            }
            return $orderBy;
        }

        return [];
    }

    private function normalizeDateTime(mixed $value): ?DateTimeImmutable
    {
        if ($value instanceof DateTimeImmutable) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            try {
                return new DateTimeImmutable($value);
            } catch (Exception) {
                return null;
            }
        }
        return null;
    }

    public static function create(Entity $prototype, mixed $params): self
    {
        return new self($prototype, $params);
    }
}