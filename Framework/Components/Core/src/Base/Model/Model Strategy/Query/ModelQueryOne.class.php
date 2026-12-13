<?php

declare(strict_types=1);

class ModelQueryOne extends AbstractModelBaseQuery
{
    public function execute(EntityManagerInterface $em, Entity $entity, mixed $params): QueryResult
    {
        $qp = ModelQueryPayload::create($entity, $params);
        $processed = ProcessedConditions::fromQueryPayload($entity, $qp);

        $em->getRepository($processed->entity)->findOneBy(
            $processed->conditions,
            $qp->getSelect(),
        );

        return $this->getQueryResult($em, 'single');
    }
}
