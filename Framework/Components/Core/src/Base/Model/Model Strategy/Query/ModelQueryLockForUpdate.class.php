<?php

declare(strict_types=1);

final class ModelQueryLockForUpdate extends AbstractModelBaseQuery
{
    public function execute(EntityManagerInterface $em, Entity $entity, mixed $params): QueryResult
    {
        $qp = ModelQueryPayload::create($entity, $params);

        if (empty($qp->getConditions())) {
            throw new InvalidArgumentException('lockForUpdate requires at least one condition.');
        }

        $processed = ProcessedConditions::fromQueryPayload($entity, $qp);

        $em->getRepository($processed->entity)->findLockForUpdate(
            $processed->conditions,
            $qp->getLimit(),
            $qp->getOffset(),
            $qp->getSelect(),
        );

        return $this->getQueryResult($em, 'all');
    }
}