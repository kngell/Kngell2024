<?php

declare(strict_types=1);

class ModelQueryFirst extends AbstractModelBaseQuery
{
    public function execute(EntityManagerInterface $em, Entity $entity, mixed $params): QueryResult
    {
        $qp = ModelQueryPayload::create($entity, $params);
        $processed = ProcessedConditions::fromQueryPayload($entity, $qp);

        $limit = $qp->getLimit() ?? 1;

        $em->getRepository($processed->entity)->findBy(
            $processed->conditions,
            $limit,
            0,
            $qp->getSelect(),
        );

        return $this->getQueryResult($em, 'first')->setLimit($limit);
    }
}
