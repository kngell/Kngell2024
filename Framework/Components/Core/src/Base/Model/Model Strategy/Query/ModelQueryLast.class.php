<?php

declare(strict_types=1);

class ModelQueryLast extends AbstractModelBaseQuery
{
    public function execute(EntityManagerInterface $em, Entity $entity, mixed $params): QueryResult
    {
        $qp = ModelQueryPayload::create($entity, $params);
        $processed = ProcessedConditions::fromQueryPayload($entity, $qp);

        $limit = $qp->getLimit() ?? 1;

        $em->getRepository($processed->entity)->findAll(
            $processed->conditions,
            null,
            null,
            $qp->getSelect(),
        );

        return $this->getQueryResult($em)->setOperation('last')->setLastLimit($limit);
    }
}
