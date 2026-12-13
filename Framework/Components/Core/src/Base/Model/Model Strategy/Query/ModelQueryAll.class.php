<?php

declare(strict_types=1);

class ModelQueryAll extends AbstractModelBaseQuery
{
    public function execute(EntityManagerInterface $em, Entity $entity, mixed $params): QueryResult
    {
        $qp = ModelQueryPayload::create($entity, $params);
        $processed = ProcessedConditions::fromQueryPayload($entity, $qp);

        $em->getRepository($processed->entity)->findAll(
            $processed->conditions,
            $qp->getLimit(),
            $qp->getOffset(),
            $qp->getSelect(),
        );

        return $this->getQueryResult($em, 'all');
    }
}