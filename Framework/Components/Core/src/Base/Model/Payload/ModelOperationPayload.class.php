<?php

declare(strict_types=1);

final class ModelOperationPayload
{
    private array $updatesById = [];
    private array $inserts = [];
    private array $ids = [];
    private int|string|null $updateId = null;
    private mixed $normalizedData = null;
    private array $conditions = [];
    private bool $hasExplicitConditions = false;
    private ?string $deleteOption = null;
    private ?DateTimeImmutable $archivedAt = null;

    public function __construct(
        private mixed $data,
        private bool $isCollection,
        private Entity $prototype,
        private ?string $keyProperty = null,
        private ?string $keyField = null,
        private array $returning = [],
        array $params = [],
    ) {
        $normalizer = new ModelConditionNormalizer($prototype);
        $normalized = $normalizer->normalize($params);

        $this->conditions = $normalized['conditions'];
        $this->hasExplicitConditions = $normalized['hasExplicitConditions'];
        $this->deleteOption = $normalizer->extractDeleteOption($normalized['modifiers']);
        $this->archivedAt = $normalizer->extractArchivedAt($normalized['modifiers']);

        // Single + collection consistency: an explicitly supplied invalid pk
        // is a user error. Per-item throws happen inside normalizeSingleItem.
        $this->normalizedData = $this->normalizeDataWithTypeHandler($data);
        $this->validate();

        if ($this->isCollection) {
            $this->splitCollection();
        } else {
            $this->updateId = $this->resolveUpdateId($this->normalizedData);
            if ($this->updateId === null
                && is_array($this->data)
                && ArrayUtils::isAssoc($this->data)) {
                $this->updateId = $this->resolveIdFromArray($this->data);
            }
        }
    }

    // ─── Accessors ───────────────────────────────────────────

    public function getConditions(): array
    {
        return $this->conditions;
    }

    public function hasConditions(): bool
    {
        return $this->conditions !== [];
    }

    public function hasExplicitConditions(): bool
    {
        return $this->hasExplicitConditions;
    }

    public function getDeleteOption(): ?string
    {
        return $this->deleteOption;
    }

    public function getArchivedAt(): ?DateTimeImmutable
    {
        return $this->archivedAt;
    }

    public function getReturning(): array
    {
        return $this->returning;
    }

    public function getData(): mixed
    {
        return $this->normalizedData;
    }

    public function getRawData(): mixed
    {
        return $this->data;
    }

    public function isCollection(): bool
    {
        return $this->isCollection;
    }

    public function getEntityClass(): string
    {
        return $this->prototype::class;
    }

    public function getPrototype(): Entity
    {
        return $this->prototype;
    }

    public function getKeyProperty(): ?string
    {
        return $this->keyProperty;
    }

    public function getKeyField(): ?string
    {
        return $this->keyField;
    }

    public function getIds(): array
    {
        return $this->ids;
    }

    public function getInserts(): array
    {
        return $this->inserts;
    }

    public function hasInserts(): bool
    {
        return $this->inserts !== [];
    }

    public function hasIds(): bool
    {
        return $this->ids !== [];
    }

    public function hasId(): bool
    {
        return $this->updateId !== null || $this->ids !== [];
    }

    public function getUpdateId(): int|string|null
    {
        return $this->updateId;
    }

    public function getUpdatesById(): array
    {
        return $this->updatesById;
    }

    public function isConditionalUpdate(): bool
    {
        return !$this->hasId() && $this->hasConditions();
    }

    public function isConditionalOnly(): bool
    {
        return !$this->isCollection()
            && !$this->hasId()
            && $this->hasConditions();
    }

    public function getConditionsWithPk(): array
    {
        $conditions = $this->getConditions();
        $pkCondition = $this->buildPkCondition();

        if ($pkCondition === null) {
            return $conditions;
        }

        $conditions = $this->deduplicatePkSpellings($conditions, $pkCondition);
        $this->assertPkConflictFree($pkCondition, $conditions);

        // Preserve the caller's list shape only when they actually passed one.
        // Empty or assoc conditions merge as assoc.
        if ($conditions !== [] && array_is_list($conditions)) {
            $pk = [];
            foreach ($pkCondition as $k => $v) {
                $pk[] = $k;
                $pk[] = $v;
            }
            return array_merge($pk, $conditions);
        }

        return $pkCondition + $conditions;
    }

    public function isSoftDelete(): ?bool
    {
        $option = DeleteOption::fromString($this->deleteOption);

        return $option?->isSoft();
    }

    public function resolveId(mixed $item): int|string|null
    {
        if ($item instanceof Entity) {
            return $this->resolveUpdateId($item);
        }

        if (is_array($item) && ArrayUtils::isAssoc($item)) {
            return $this->resolveIdFromArray($item);
        }

        return null;
    }

    private function resolveIdFromArray(array $item): int|string|null
    {
        foreach ($this->pkSpellings() as $spelling) {
            if (!array_key_exists($spelling, $item)) {
                continue;
            }
            $value = $item[$spelling];
            if ($value === null || $value === '' || $value === 0) {
                continue;
            }
            return $value;
        }
        return null;
    }

    // ─── Normalization / validation ──────────────────────────

    private function normalizeDataWithTypeHandler(mixed $data): mixed
    {
        if ($data === null) {
            return null;
        }

        if (!$this->isCollection) {
            return $this->normalizeSingleItem($data, allowEmptyKey: false);
        }

        if ($data instanceof CollectionInterface) {
            $data = $data->all();
        }
        if (!is_array($data)) {
            throw new InvalidArgumentException('Collection data must be an array');
        }

        $normalized = [];
        foreach ($data as $item) {
            // Collection items: empty key => insert. Throw for explicit invalid
            // pk? Per locked decision, throw consistently. If the user wants
            // to insert an item, omit the key entirely from that item's array.
            $normalized[] = $this->normalizeSingleItem($item, allowEmptyKey: false);
        }
        return $normalized;
    }

    private function normalizeSingleItem(mixed $item, bool $allowEmptyKey): mixed
    {
        if ($item instanceof Entity) {
            return $item;
        }
        if (!is_array($item)) {
            throw new InvalidArgumentException('Data must be an array or Entity');
        }

        if (!$allowEmptyKey) {
            $this->assertNoEmptyKeyValue($item);
        }

        $item = $this->normalizeKeySpelling($item);

        $normalizedEntity = clone $this->prototype;
        $normalizedEntity->assign($item);
        return $normalizedEntity;
    }

    private function assertNoEmptyKeyValue(array $item): void
    {
        foreach ($this->pkSpellings() as $spelling) {
            if (!array_key_exists($spelling, $item)) {
                continue;
            }
            $value = $item[$spelling];
            if ($value === null || $value === '' || $value === 0) {
                throw new DataAccessLayerException(sprintf(
                    'Invalid primary key: "%s" was provided with an empty value (%s). '
                    . 'Omit the key entirely for inserts, or supply a non-zero value.',
                    $spelling,
                    var_export($value, true),
                ));
            }
        }
    }

    private function normalizeKeySpelling(array $item): array
    {
        if ($this->keyField === null || $this->keyProperty === null) {
            return $item;
        }
        if ($this->keyField === $this->keyProperty) {
            return $item;
        }
        if (!array_key_exists($this->keyProperty, $item)) {
            return $item;
        }

        $propertyValue = $item[$this->keyProperty];

        if (array_key_exists($this->keyField, $item)) {
            $fieldValue = $item[$this->keyField];
            if ((string) $fieldValue === (string) $propertyValue) {
                unset($item[$this->keyProperty]);
            }
            return $item;
        }

        $item[$this->keyField] = $propertyValue;
        unset($item[$this->keyProperty]);
        return $item;
    }

    private function validate(): void
    {
        if ($this->isCollection && !is_array($this->normalizedData)) {
            throw new InvalidArgumentException('Collection data must be an array after normalization');
        }
        if (!$this->isCollection
            && !$this->normalizedData instanceof Entity
            && !is_array($this->normalizedData)) {
            throw new InvalidArgumentException('Single entity data must be an Entity or array after normalization');
        }
    }

    // ─── Id resolution ───────────────────────────────────────

    private function splitCollection(): void
    {
        $this->ids = [];
        $this->updatesById = [];
        $this->inserts = [];

        $rawList = is_array($this->data) ? array_values($this->data) : [];

        foreach ($this->normalizedData as $i => $item) {
            $id = $this->resolveUpdateId($item);

            if ($id === null) {
                $rawItem = $rawList[$i] ?? null;
                if (is_array($rawItem) && ArrayUtils::isAssoc($rawItem)) {
                    $id = $this->resolveIdFromArray($rawItem);
                }
            }

            if ($id !== null) {
                $this->ids[] = $id;
                $this->updatesById[$id] = $item;
            } else {
                $this->inserts[] = $item;
            }
        }
    }

    private function resolveUpdateId(mixed $item): int|string|null
    {
        if ($item instanceof Entity) {
            if (!$item->entityKeyIsInitialzed()) {
                return null;
            }
            $value = $item->getEntityPrimarykeyValue();
            if ($value === null || $value === '' || $value === 0) {
                return null;
            }
            return $value;
        }

        if (is_array($item) && ArrayUtils::isAssoc($item)) {
            return $this->resolveIdFromArray($item);
        }

        return null;
    }

    private function pkSpellings(): array
    {
        $spellings = [];
        if ($this->keyField !== null) {
            $spellings[] = $this->keyField;
        }
        if ($this->keyProperty !== null) {
            $spellings[] = $this->keyProperty;
        }
        return array_values(array_unique($spellings));
    }

    // ─── Conflict / dedupe ───────────────────────────────────

    private function buildPkCondition(): ?array
    {
        if ($this->keyField === null) {
            return null;
        }

        if ($this->hasIds()) {
            $ids = array_values(array_unique($this->getIds()));
            return $ids !== [] ? [$this->keyField => $ids] : null;
        }

        if ($this->updateId !== null) {
            return [$this->keyField => $this->updateId];
        }

        return null;
    }

    private function deduplicatePkSpellings(array $conditions, array $pkCondition): array
    {
        $pkValue = $pkCondition[$this->keyField] ?? null;
        foreach ($this->pkSpellings() as $spelling) {
            if (!array_key_exists($spelling, $conditions)) {
                continue;
            }
            $candidate = $conditions[$spelling];
            if ((string) $candidate === (string) $pkValue && $spelling !== $this->keyField) {
                unset($conditions[$spelling]);
            }
        }
        return $conditions;
    }

    private function assertPkConflictFree(array $pkCondition, array $conditions): void
    {
        $expected = $pkCondition[$this->keyField] ?? null;
        if ($expected === null) {
            return;
        }

        foreach ($this->pkSpellings() as $spelling) {
            if (!array_key_exists($spelling, $conditions)) {
                continue;
            }
            $existing = $conditions[$spelling];

            if (is_array($existing) || is_array($expected)) {
                $same = (array) $existing === (array) $expected;
            } else {
                $same = (string) $existing === (string) $expected;
            }

            if (!$same) {
                throw new DataAccessLayerException(sprintf(
                    'Conflicting primary key: data says %s = %s, conditions say %s = %s.',
                    $this->keyField,
                    is_array($expected) ? json_encode($expected) : (string) $expected,
                    $spelling,
                    is_array($existing) ? json_encode($existing) : (string) $existing,
                ));
            }
        }
    }

    // ─── Factory (unchanged) ─────────────────────────────────

    public static function create(
        mixed $data,
        Entity $prototype,
        array $returning = [],
        array $params = [],
    ): self {
        $isCollection = self::determineIfCollection($data);

        $keyProperty = $prototype->getEntityKeyProperty();
        $keyField = $prototype->getEntityKeyField();

        return new self(
            data: $data,
            isCollection: $isCollection,
            prototype: $prototype,
            keyProperty: is_string($keyProperty) ? $keyProperty : null,
            keyField: is_string($keyField) ? $keyField : null,
            returning: $returning,
            params: $params,
        );
    }

    private static function determineIfCollection(mixed $data): bool
    {
        if ($data instanceof CollectionInterface) {
            return true;
        }
        if (is_array($data)) {
            return ArrayUtils::isArrayList($data) || ArrayUtils::isObjectList($data);
        }
        return false;
    }
}