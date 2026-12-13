<?php

declare(strict_types=1);

class ModelQueryPage extends AbstractModelBaseQuery
{
    public function execute(EntityManagerInterface $em, Entity $entity, mixed $params): QueryResult
    {
        $qp = ModelQueryPayload::create($entity, $params);
        $processed = ProcessedConditions::fromQueryPayload($entity, $qp);

        $em->getRepository($processed->entity)->findBy(
            $processed->conditions,
            $qp->getPerPage(),
            $qp->getCalculatedOffset(),
            $qp->getSelect(),
        );

        return $this->getQueryResult($em, 'page')
            ->setPagination($qp->getPage(), $qp->getPerPage());
    }
}
