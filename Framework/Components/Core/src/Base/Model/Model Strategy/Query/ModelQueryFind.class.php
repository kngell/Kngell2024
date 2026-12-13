<?php

declare(strict_types=1);

class ModelQueryFind extends AbstractModelBaseQuery
{
    public function execute(EntityManagerInterface $em, Entity $entity, mixed $params): QueryResult
    {
        $keyField = $entity->getEntityKeyField() ?? 'id';
        $qp = ModelQueryPayload::create($entity, [$keyField => $params]);
        $processed = ProcessedConditions::fromQueryPayload($entity, $qp);

        $id = $processed->conditions[$keyField] ?? $params;
        if (is_array($id)) {
            $id = reset($id);
        }

        $em->getRepository($processed->entity)->findByID($id);

        return $this->getQueryResult($em, 'single');
    }
}
