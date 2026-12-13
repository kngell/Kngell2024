<?php

declare(strict_types=1);

class ModelOperationUpdate extends AbstractModelBaseOperations
{
    public function execute(EntityManagerInterface $em, Entity $prototype, mixed $params): QueryResult
    {
        if (!$params instanceof ModelOperationPayload) {
            throw new DataAccessLayerException(
                'ModelOperationUpdate requires a ModelOperationPayload; use Model::save()/Model::update().',
            );
        }
        $payload = $params;

        if (!$payload->isCollection() && !$payload->hasId() && !$payload->hasConditions()) {
            throw new DataAccessLayerException(
                'Update requires an id, conditions, or a non-empty collection; none were provided.',
            );
        }

        if ($payload->isCollection() && $payload->getData() === []) {
            return $this->getQueryResult($em, true, 'Empty collection: nothing to update.');
        }

        if ($payload->isConditionalOnly()) {
            $update = $this->handleConditionalUpdate($em, $payload, $prototype);
        } elseif (!$payload->isCollection()) {
            $update = $this->handleUpdate($em, $payload);
        } else {
            $update = $this->handleBulkUpdate($em, $payload, $prototype);
        }

        $results = $this->getQueryResult($update->em, $update->skipped)->setLastUpdateId($update->lastUpdateId);

        if ($update->skipped) {
            $results->setSkipped(true, 'No changes detected in entity fields.');
        }
        return $results;
    }

    private function handleUpdate(
        EntityManagerInterface $em,
        ModelOperationPayload $payload,
    ): ModelUpdateResult {
        if (!$payload->getKeyField()) {
            throw new DataAccessLayerException('Entity has no key field defined');
        }
        $normalizedEntity = $payload->getData();
        $id = $payload->getUpdateId();

        $dbEntity = $this->md->getFromIdentityMap($id);
        if ($dbEntity === null) {
            $dbResult = $this->md->one($payload->getConditionsWithPk());
            if (!$dbResult->exists()) {
                return new ModelUpdateResult(em: $em);
            }
            $dbEntity = $dbResult->asClass();
            $this->md->addToIdentityMap($dbEntity);
        }

        $wasTracking = $dbEntity->isTracking();
        if (!$wasTracking) {
            $dbEntity->track();
        }

        if ($normalizedEntity instanceof Entity) {
            $dbEntity->assign($this->mergeWithDb(
                $normalizedEntity->toArray(),
                $dbEntity->toArray(),
                (string) $payload->getKeyField(),              // ← pass keyField
            ));
        }

        $skipped = true;
        if ($dbEntity->hasChanges()) {
            $isSoftDelete = $payload->isSoftDelete() === true;
            $archivedAt = $isSoftDelete ? $payload->getArchivedAt() : null;
            $this->utils->updateTimestamps($dbEntity, $archivedAt);

            $processed = ProcessedConditions::fromPayload($dbEntity, $payload);
            $em->setEntity($processed->entity);

            $em->getRepository($processed->entity)->update(
                $processed->entity->table(),
                $processed->conditions,
                $payload->getReturning(),
            );
            $skipped = false;
        }

        $lastUpdateId = $dbEntity->getEntityPrimarykeyValue();

        if (!$wasTracking) {
            $dbEntity->stopTracking();
        }

        return new ModelUpdateResult(
            em: $em,
            lastUpdateId: $lastUpdateId,
            skipped: $skipped,
        );
    }

    private function handleBulkUpdate(
        EntityManagerInterface $em,
        ModelOperationPayload $payload,
        Entity $prototype,
    ): ModelUpdateResult {
        $updatesById = $payload->getUpdatesById();

        if ($updatesById === []) {
            throw new DataAccessLayerException(
                'Bulk update requires ids in the collection. '
                . 'For a conditional update of a single row, use Model::update($data, $conditions) '
                . 'without ids.',
            );
        }

        $rawById = $this->indexRawUpdates($payload->getRawData(), $payload);
        $processed = ProcessedConditions::fromPayload($prototype, $payload);
        $keyField = (string) ($payload->getKeyField() ?? $prototype->getEntityKeyField() ?? 'id');

        $dbEntities = $this->md->all($processed->conditions)->asClass();
        $this->md->addToIdentityMap($dbEntities);

        $collection = new Collection();
        $targetedIds = [];
        $tracked = [];

        /** @var Entity $dbEntity */
        foreach ($dbEntities as $dbEntity) {
            $id = $dbEntity->getEntityPrimarykeyValue();
            $targetedIds[] = $id;

            if (!isset($updatesById[$id])) {
                continue;
            }

            if (!$dbEntity->isTracking()) {
                $dbEntity->track();
                $tracked[] = $dbEntity;
            }

            $userRow = $updatesById[$id] instanceof Entity
                ? $updatesById[$id]->toArray()
                : $updatesById[$id];

            $dbEntity->assign($this->mergeWithDb(
                $userRow,
                $dbEntity->toArray(),
                $keyField,                                          // ← pass keyField
            ));

            if ($dbEntity->hasChanges()) {
                $isSoftDelete = $payload->isSoftDelete() === true;
                $archivedAt = $isSoftDelete ? $payload->getArchivedAt() : null;
                $this->utils->updateTimestamps($dbEntity, $archivedAt);
                $collection->add($dbEntity);
            }
        }
        $skipped = $collection->isEmpty();

        if (!$skipped) {
            $em->setEntity($collection);
            $repository = $em->getRepository($collection->first());
            $returning = $payload->getReturning();

            if ($returning !== []) {
                $rows = $this->buildBulkUpdateRows($rawById, $collection->all(), $keyField);
                $conditions = $processed->conditions;

                $repository->bulkUpdate(
                    $em->table(),
                    $rows,
                    $conditions,
                    BulkUpdateType::CASE_WHEN,
                    $returning,
                );
            } else {
                $repository->bulkUpdate($em->table(), [], []);
            }
        }

        // Symmetric tracking lifecycle.
        foreach ($tracked as $entity) {
            $entity->stopTracking();
        }
        return new ModelUpdateResult(
            em: $em,
            lastUpdateId: $targetedIds,
            skipped: $skipped,
        );
    }

    /**
     * @return array<int|string, array>
     */
    private function indexRawUpdates(mixed $rawData, ModelOperationPayload $payload): array
    {
        if (!is_array($rawData)) {
            return [];
        }

        $indexed = [];
        foreach ($rawData as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = $payload->resolveId($item);
            if ($id !== null) {
                $indexed[$id] = $item;
            }
        }

        return $indexed;
    }

    private function buildBulkUpdateRows(array $rawById, array $dbEntities, string $keyField): array
    {
        $rows = [];

        /** @var Entity $dbEntity */
        foreach ($dbEntities as $dbEntity) {
            $id = $dbEntity->getEntityPrimarykeyValue();
            $raw = $rawById[$id] ?? [];
            if (!is_array($raw)) {
                continue;
            }

            $current = $dbEntity->toArray();
            $columns = [];
            foreach (array_keys($raw) as $rawColumn) {
                $column = StringUtils::camelCaseToSnakeCase((string) $rawColumn);
                if ($column !== $keyField && $column !== 'id') {
                    $columns[] = $column;
                }
            }
            if ($dbEntity instanceof TimestampableInterface && array_key_exists('updated_at', $current)) {
                $columns[] = 'updated_at';
            }

            $row = [];
            foreach (array_unique($columns) as $column) {
                if (array_key_exists($column, $current)) {
                    $row[$column] = $current[$column];
                }
            }
            if ($row !== []) {
                $rows[$id] = $row;
            }
        }

        return $rows;
    }

    private function handleConditionalUpdate(
        EntityManagerInterface $em,
        ModelOperationPayload $payload,
        Entity $prototype,
    ): ModelUpdateResult {
        $processed = ProcessedConditions::fromPayload($prototype, $payload);
        if ($processed->conditions === []) {
            throw new DataAccessLayerException('Conditions required for conditional update');
        }
        $conditions = $processed->conditions;

        $setData = $this->buildConditionalUpdateSetData($payload, $prototype);

        $em->getRepository($prototype)->conditionalUpdate(
            table: $prototype->table(),
            data: $setData,
            conditions: $conditions,
            returning: $payload->getReturning(),
        );

        return new ModelUpdateResult(
            em: $em,
            lastUpdateId: null,
            skipped: false,
        );
    }

    private function buildConditionalUpdateSetData(
        ModelOperationPayload $payload,
        Entity $prototype,
    ): array {
        $rawData = $payload->getRawData();

        if ($rawData instanceof Entity) {
            $setData = array_filter($rawData->toArray(), static fn ($v) => $v !== null);
        } elseif (is_array($rawData)) {
            $setData = $rawData;
        } else {
            throw new DataAccessLayerException(
                'Conditional update requires an Entity or an associative array of fields.',
            );
        }

        $keyField = $prototype->getEntityKeyField();
        unset($setData[$keyField], $setData['id']);

        if ($setData === []) {                                         // ← new guard
            throw new DataAccessLayerException(
                'Conditional update requires at least one non-key column to update.',
            );
        }

        if (!$this->callerSuppliedUpdatedAt($setData, $prototype)
            && $prototype->hasProperty('updated_at')
        ) {
            $isSoftDelete = $payload->isSoftDelete() === true;
            $archivedAt = $payload->getArchivedAt();

            $timestamp = ($isSoftDelete && $archivedAt !== null)
                ? $archivedAt
                : $this->utils->now();

            $setData['updated_at'] = $timestamp->format('Y-m-d H:i:s');
        }

        return $setData;
    }

    private function callerSuppliedUpdatedAt(array $setData, Entity $prototype): bool
    {
        if (array_key_exists('updated_at', $setData)) {
            return true;
        }

        $property = $prototype->getProperty('updated_at');
        if ($property === null) {
            return false;
        }

        return array_key_exists($property->getName(), $setData);
    }

    /**
     * @param array  $userRow  Payload-derived row (may carry nulls for untouched fields)
     * @param array  $dbRow    DB snapshot (authoritative for PK and untouched fields)
     * @param string $keyField Primary key field name
     */
    private function mergeWithDb(array $userRow, array $dbRow, string $keyField): array
    {
        $supplied = array_filter($userRow, static fn ($v) => $v !== null);
        if (array_key_exists($keyField, $supplied)) {
            $userPk = $supplied[$keyField];
            $dbPk = $dbRow[$keyField] ?? null;
            if ((string) $userPk !== (string) $dbPk) {
                throw new DataAccessLayerException(sprintf(
                    "Payload PK '%s' does not match DB PK '%s' for column '%s'.",
                    (string) $userPk,
                    $dbPk === null ? 'NULL' : (string) $dbPk,
                    $keyField,
                ));
            }
            unset($supplied[$keyField]);
        }

        return array_replace($dbRow, $supplied);
    }
}