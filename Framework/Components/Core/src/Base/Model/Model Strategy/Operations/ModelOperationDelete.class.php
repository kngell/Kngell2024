<?php

declare(strict_types=1);

class ModelOperationDelete extends AbstractModelBaseOperations
{
    public function execute(EntityManagerInterface $em, Entity $entity, mixed $params): QueryResult
    {
        if (!$params instanceof ModelOperationPayload) {
            throw new DataAccessLayerException(
                'ModelOperationDelete requires a ModelOperationPayload; use Model::delete().',
            );
        }
        $payload = $params;

        $processed = ProcessedConditions::fromPayload($em->getEntityContext(), $payload);

        $isSoftDeletable = $processed->entity instanceof SoftDeletableInterface;
        $isSoftDelete = $payload->isSoftDelete();   // ?bool: true / false / null

        // Explicit soft delete requested.
        if ($isSoftDelete === true) {
            if (!$isSoftDeletable) {
                throw new DataAccessLayerException(sprintf(
                    'Cannot soft-delete %s: not a SoftDeletableInterface. '
                    . 'Use deleteOption="permanent" for a hard delete.',
                    $processed->entity::class,
                ));
            }
            return $this->softDelete($em, $processed, $payload);
        }

        return $this->hardDelete($em, $processed->entity, $processed->conditions);
    }

    private function softDelete(
        EntityManagerInterface $em,
        ProcessedConditions $processed,
        ModelOperationPayload $payload,
    ): QueryResult {
        /** @var Entity|SoftDeletableInterface $prototype */
        $prototype = $processed->entity;

        if ($prototype->isDeleted()) {
            $result = $this->getQueryResult($em);
            $result->setSkipped(true, 'Entity is already soft deleted');
            return $result;
        }

        $archivedAt = $payload->getArchivedAt() ?? $this->utils->now();

        $data = $payload->getData();

        if ($data === null) {
            return $this->getQueryResult($em, true, 'No data to archive');
        }

        if ($data instanceof SoftDeletableInterface) {
            $data->softDelete($archivedAt);
            $entity = $data;
        } elseif (is_array($data)) {
            $collection = new Collection();
            foreach ($data as $item) {
                if (!$item instanceof SoftDeletableInterface) {
                    throw new DataAccessLayerException(sprintf(
                        'Cannot soft-delete %s: not a SoftDeletableInterface.',
                        get_debug_type($item),
                    ));
                }
                $item->softDelete($archivedAt);
                $collection->add($item);
            }
            if ($collection->isEmpty()) {
                return $this->getQueryResult($em, true, 'No data to archive');
            }
            $entity = $collection;
        } else {
            throw new DataAccessLayerException(
                'Unsupported data type for soft delete: ' . get_debug_type($data),
            );
        }

        // Build the update payload explicitly. The delete payload's deleteOption
        // and archivedAt must ride along so handleConditionalUpdate knows to
        // stamp updated_at = $archivedAt (not now()).
        $updatePayload = ModelOperationPayload::create(
            data: $entity,
            prototype: $prototype,
            returning: $payload->getReturning(),
            params: [
                'conditions' => $processed->conditions,
                'deleteOption' => DeleteOption::SOFT->value,
                'archived_at' => $archivedAt,
            ],
        );

        $updateResult = $this->md->update($updatePayload);

        if ($updateResult === null) {
            return $this->getQueryResult($em, true, 'No active records to archive');
        }

        return $this->buildSoftDeleteResult($updateResult);
    }

    private function buildSoftDeleteResult(QueryResult $updateResult): QueryResult
    {
        if ($updateResult->getAffectedRows() === 0) {
            $updateResult->setSkipped(true, 'No active records to archive');
            return $updateResult;
        }
        return $updateResult->setSqlOperation(SqlStatement::DELETE);
    }

    private function hardDelete(EntityManagerInterface $em, Entity $entity, array $conditions = []): QueryResult
    {
        $repository = $em->getRepository($entity);
        $repository->delete($conditions);

        $result = $this->getQueryResult($em);

        if ($result->getAffectedRows() === 0) {
            $result->setSkipped(true, 'No records found to delete');
        }

        return $result;
    }
}