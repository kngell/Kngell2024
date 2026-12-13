<?php

declare(strict_types=1);

abstract class Model
{
    use ModelConvenientMethodsTrait;
    use BatchSaveTrait;
    protected const string DELETE_OPTION = 'deleteOption';
    protected const string DEFAULT_ENTITY = 'defaultEntity';

    protected string $entityClassName;
    protected Entity $entity;
    protected array $columns = [];
    private array $eventData = [];
    private array $returningFields = [];
    protected static array $identityMap = [];

    public function __construct(
        protected EntityManagerInterface $em,
        protected EntityFactoryInterface $factory,
        private ModelContextInterface $context,
        private ModelUtilityInterface $utils,
    ) {
        $this->entityClassName = $this->resolveEntityClassName();
        $this->getEntity();
        $this->context->initialize($this, $this->utils);
    }

    // ═════════════ __call ═════════════

    public function __call(string $method, array $arguments): mixed
    {
        try {
            return $this->context->execute($method, $this->em, $this->entity, $arguments[0] ?? []);
        } catch (InvalidArgumentException $e) {
            throw new BadMethodCallException("Method $method does not exist", 0, $e);
        }
    }

    public function raw(string $sql, string $mode = 'all'): ?QueryResult
    {
        return $this->context->execute('raw', $this->em, $this->entity, [
            'sql' => $sql,
            'mode' => $mode,
        ]);
    }

    public function all(array $params = [], bool $withRelations = false): QueryResult
    {
        $params = $this->mergeCachedColumns($params);

        $result = $this->context->execute('all', $this->em, $this->entity, $params);

        if ($withRelations) {
            $result->setFetchStrategy(FetchStrategy::RELATIONSHIP_AWARE);
        }

        return $result;
    }

    public function columns(string ...$columns): self
    {
        if (!ArrayUtils::isStringList($columns)) {
            throw new BadQueryArgumentException('Columns must be a list of string');
        }
        $this->columns = $columns;
        return $this;
    }

    public function one(array $params = [], bool $withRelations = false): QueryResult
    {
        $params = $this->mergeCachedColumns($params);
        $result = $this->context->execute('one', $this->em, $this->entity, $params);
        if ($withRelations) {
            $result->setFetchStrategy(FetchStrategy::RELATIONSHIP_AWARE);
        }
        return $result;
    }

    public function findManyByIds(array $ids = []): QueryResult
    {
        if (empty($ids)) {
            return $this->em->getQueryResult()->setSkipped(true, 'No IDs provided');
        }

        $keyField = $this->entity->getEntityKeyField();
        if (!$keyField) {
            throw new DataAccessLayerException('Entity does not have a key field defined');
        }

        $conditions = [$keyField => array_unique($ids)];
        return $this->all($conditions);
    }

    public function find(string|int $id): QueryResult
    {
        // if (isset(self::$identityMap[static::class][$id])) {
        //     return self::$identityMap[static::class][$id];
        // }
        return $this->context->execute('find', $this->em, $this->entity, $id);
    }

    public function lockForUpdate(array $params = []): QueryResult
    {
        $params = $this->mergeCachedColumns($params);
        return $this->context->execute('lockForUpdate', $this->em, $this->entity, $params);
    }

    public function first(array $params = [], int $limit = 1): QueryResult
    {
        if (!array_key_exists('limit', $params)) {
            $params['limit'] = $limit;
        }
        $params = $this->mergeCachedColumns($params);
        return $this->context->execute('first', $this->em, $this->entity, $params);
    }

    public function last(array $params = [], int $limit = 1): QueryResult
    {
        if (!array_key_exists('limit', $params)) {
            $params['limit'] = $limit;
        }
        $params = $this->mergeCachedColumns($params);
        return $this->context->execute('last', $this->em, $this->entity, $params);
    }

    public function page(int $page, int $perPage, array $conditions = [], array $columns = []): QueryResult
    {
        $params = ['page' => $page, 'perPage' => $perPage, 'columns' => $columns, 'conditions' => $conditions];
        $params = $this->mergeCachedColumns($params);
        return $this->context->execute('page', $this->em, $this->entity, $params);
    }

    public function ids(array $params = []): QueryResult
    {
        $this->columns = [];

        $keyField = $this->entity->getEntityKeyField();
        if ($keyField && !array_key_exists('keyField', $params)) {
            $params['keyField'] = $keyField;
        }

        return $this->context->execute('ids', $this->em, $this->entity, $params);
    }

    public function get(int $limit, array $conditions = []): QueryResult
    {
        $params = ['conditions' => $conditions, 'limit' => $limit];
        $params = $this->mergeCachedColumns($params);
        return $this->context->execute('get', $this->em, $this->entity, $params);
    }

    public function save(null|array|Entity $data = null, array $params = []): QueryResult
    {
        [$payload] = $this->utils->prepareSave($data, $this->entity, $params);

        if ($payload->isCollection()) {
            return $this->syncCollection($payload);
        }
        if ($payload->hasId() || $payload->isConditionalUpdate()) {
            return $this->update($payload);
        }
        return $this->insert($payload);
    }

    public function insert(mixed $data = null, array $params = []): QueryResult
    {
        if (!$data instanceof ModelOperationPayload) {
            $data = $this->utils->prepareSave($data, $this->entity, $params)[0];
        }
        return $this->context->execute('insert', $this->em, $this->entity, $data);
    }

    public function update(mixed $data = null, array $params = []): ?QueryResult
    {
        if (!$data instanceof ModelOperationPayload) {
            [$data] = $this->utils->prepareSave($data, $this->entity, $params);
        }
        return $this->context->execute('update', $this->em, $this->entity, $data);
    }

    public function delete(mixed $params = []): QueryResult
    {
        $originalParams = $params;
        if (is_array($params) && array_key_exists('returning', $params)) {
            throw new DataAccessLayerException('RETURNING is not supported on delete yet.');
        }

        try {
            $entity = $this->entity;
            if (is_array($params) && !empty($params[self::DEFAULT_ENTITY])) {
                $entity = $params[self::DEFAULT_ENTITY];
                unset($params[self::DEFAULT_ENTITY]);
            }
            if (is_int($params) || is_string($params)) {
                $params = [$this->entity->getEntityKeyField() => $params];
            }

            $data = [];
            if (is_array($params) && array_key_exists('data', $params)) {
                $data = $params['data'];
                unset($params['data']);
            }

            $payload = ModelOperationPayload::create(
                $data,
                $entity,
                [],
                is_array($params) ? $params : [],
            );

            return $this->context->execute('delete', $this->em, $entity, $payload);
        } finally {
            if (is_string($originalParams)) {
                $this->clearIdentityMap($originalParams);
            } elseif (is_array($originalParams) && isset($originalParams['id'])) {
                $this->clearIdentityMap($originalParams['id']);
            }
        }
    }

    public function createFromArray(array $data): Entity
    {
        return $this->entity->assign($data);
    }

    public function restore(mixed $params = []): QueryResult
    {
        if (is_array($params) && array_key_exists('returning', $params)) {
            throw new DataAccessLayerException('RETURNING is not supported on restore yet.');
        }

        if (is_int($params) || is_string($params)) {
            $params = [$this->entity->getEntityKeyField() => $params];
        }

        $payload = ModelOperationPayload::create(
            [],
            $this->entity,
            [],
            is_array($params) ? $params : [],
        );

        return $this->context->execute('restore', $this->em, $this->entity, $payload);
    }
    // ============ UTILITIES ============

    public function count(array $conditions = []): int
    {
        return $this->context->execute('count', $this->em, $this->entity, $conditions)->count();
    }

    public function exists(array $conditions = []): bool
    {
        return $this->count($conditions) > 0;
    }

    public function registerStrategy(string $name, ModelStrategyInterface $strategy): void
    {
        $this->context->register($name, $strategy);
    }

    public function findOrCreate(array $criteria, array $attributes = []): Entity
    {
        $cacheKey = $this->entityClassName . ':' . serialize($criteria);
        if (isset(self::$identityMap[$cacheKey])) {
            return self::$identityMap[$cacheKey];
        }

        $result = $this->one($criteria);

        if (!$result->isEmpty()) {
            /** @var Entity */
            $entity = $result->asClass();
            self::$identityMap[$cacheKey] = $entity;
            return $entity->completeHydration();
        }
        return $this->factory->createFromClient($this->entityClassName, $attributes);
    }

    public function deobsfuscated(string $field, mixed $value): ?int
    {
        return $this->entity->deobsfuscated($field, $value);
    }

    /**
     * @return EntityManagerInterface
     */
    public function getEntityManager(): EntityManagerInterface
    {
        return $this->em;
    }

    public function getEntityKeyField(): ?string
    {
        if ($this->entity instanceof Entity) {
            return $this->entity->getEntityKeyField();
        }
        return null;
    }

    public function addToIdentityMap(Entity|array|CollectionInterface $entity): void
    {
        if ($entity instanceof Entity) {
            $this->store($entity);
            return;
        }

        if ($entity instanceof CollectionInterface) {
            $entity = $entity->all();
        }

        if (!is_array($entity) || !ArrayUtils::isObjectList($entity)) {
            throw new InvalidArgumentException(
                'addToIdentityMap expects an Entity, a list of Entity, or a CollectionInterface',
            );
        }

        foreach ($entity as $singleEntity) {
            $this->store($singleEntity);
        }
    }

    public function getFromIdentityMap(mixed $id): ?Entity
    {
        return self::$identityMap[static::class][$id] ?? null;
    }

    public function clearIdentityMap(mixed $id): void
    {
        if (isset(self::$identityMap[static::class][$id])) {
            unset(self::$identityMap[static::class][$id]);
        }
    }

    public function clearState(): void
    {
        $this->em->reset();
        if (isset(static::$identityMap[static::class])) {
            static::$identityMap[static::class] = [];
        }
    }

    /**
     * @return array
     */
    public function getEventData(): array
    {
        return $this->eventData;
    }

    public function getDeleteOptionKey(): string
    {
        return self::DELETE_OPTION;
    }

    public function getDefaultEntityKey(): string
    {
        return self::DEFAULT_ENTITY;
    }

    public function getEntity(): Entity
    {
        if (!isset($this->entity) || $this->entity->isEmpty()) {
            $this->entity = $this->factory->create(
                $this->entityClassName,
            );
        }
        return $this->entity;
    }

    public function getQueryBuilder(): SqlCompositeQueryBuilderInterface
    {
        return $this->em->setEntity($this->getEntity())->createQueryBuilder();
    }

    public function getSql(): string
    {
        return $this->em->getQueryResult()->getQueryString();
    }

    /**
     * @return array
     */
    public function getReturningFields(): array
    {
        return $this->returningFields;
    }

    protected function saveEventData(array $normalizedData): void
    {
        $keyField = $this->entity->getEntityKeyField();
        $keyProperty = $this->entity->getEntityKeyProperty();

        $id = $normalizedData[$keyField] ?? $normalizedData[$keyProperty] ?? null;

        if (!empty($id)) {
            $this->saveEntitySnapshot($id);
        }
    }

    protected function syncCollection(ModelOperationPayload $payload): QueryResult
    {
        $results = [];

        if ($payload->hasIds()) {
            $results['update'] = $this->update($payload);
        }

        if ($payload->hasInserts()) {
            $results['insert'] = $this->insert($payload);
        }

        if (empty($results)) {
            return $this->em->getQueryResult()->setSkipped(true, 'Nothing to sync');
        }

        // Single-operation case: return the actual result so RETURNING rows survive.
        if (count($results) === 1) {
            return reset($results);
        }

        // Mixed case: aggregate counts, and preserve per-operation RETURNING
        // results in subResults so the caller can retrieve them individually.
        /** @var QueryResult $finalResult */
        $finalResult = $this->em->getQueryResult();
        $totalRows = 0;
        $skipped = true;
        $reason = '';

        foreach ($results as $operation => $res) {
            if (!$res->isSuccess()) {
                return $res;
            }
            $totalRows += $res->count();
            $skipped = $skipped && $res->wasSkipped();
            $reason .= ' ' . $res->getSkipReason();
            $finalResult->addSubResult($operation, $res);
        }

        $finalResult
            ->setRowCount($totalRows)
            ->setOperation('sync')
            ->setSkipped($skipped)
            ->setSkipReason($reason)
            ->markAsAggregate();

        return $finalResult;
    }

    private function mergeCachedColumns(array $params): array
    {
        $cached = $this->columns;
        $this->columns = [];

        $explicit = $params['columns'] ?? [];
        if (!is_array($explicit)) {
            $explicit = [$explicit];
        }

        $merged = array_merge($cached, $explicit);

        if ($merged === []) {
            unset($params['columns']);
            return $params;
        }

        $params['columns'] = array_values(array_unique($merged, SORT_REGULAR));
        return $params;
    }

    private function saveEntitySnapshot(mixed $id): void
    {
        $keyField = $this->entity->getEntityKeyField();
        $entity = $this->getById($id, $keyField)?->asClass();

        if ($entity) {
            $this->eventData['old_entity_snapshot'] = clone $entity;
            $this->addToIdentityMap($entity);
        }
    }

    private function store(Entity $entity): void
    {
        $id = $entity->getEntityPrimarykeyValue();
        if ($id) {
            self::$identityMap[static::class][$id] = $entity;
        }
    }

    private function resolveEntityClassName(): string
    {
        $className = str_replace('Model', '', static::class);
        if (!is_subclass_of($className, Entity::class)) {
            throw new DataAccessLayerException('Could not resolve valid Entity class for model: ' . static::class);
        }
        return $className;
    }
}