<?php

declare(strict_types=1);

class ModelQueryIds extends AbstractModelBaseQuery
{
    public function execute(EntityManagerInterface $em, Entity $entity, mixed $params): QueryResult
    {
        $qp = ModelQueryPayload::create($entity, $params);
        $processed = ProcessedConditions::fromQueryPayload($entity, $qp);

        $keyField = $qp->getKeyField() ?? $entity->getEntityKeyField();
        $limit = $qp->getLimit() ?? ($qp->hasPagination() ? $qp->getPerPage() : null);
        $offset = $qp->getOffset() ?? ($qp->hasPagination() ? $qp->getCalculatedOffset() : null);

        $em->getRepository($processed->entity)->fetchIds(
            $processed->conditions,
            $limit,
            $offset,
            $keyField,
        );

        $result = $this->getQueryResult($em, 'ids')->setEntityKeyField($keyField);
        if ($qp->hasPagination()) {
            $result->setPagination($qp->getPage(), $qp->getPerPage());
        }
        return $result;
    }
}
