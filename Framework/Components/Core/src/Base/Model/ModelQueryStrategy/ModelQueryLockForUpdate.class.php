<?php

declare(strict_types=1);

final class ModelQueryLockForUpdate extends AbstractModelBaseQuery
{
    public function execute(
        EntityManagerInterface $em,
        Entity $entity,
        mixed $params,
    ): QueryResult {
        $queryPayload = ModelQueryPayload::create($entity, $params);
        $conditions = $queryPayload->getConditions();

        if (empty($conditions)) {
            throw new InvalidArgumentException(
                'lockForUpdate requires at least one condition.',
            );
        }

        $processed = $this->utils->processConditions($entity, $conditions);

        $em->getRepository($processed->entity)
            ->findLockForUpdate($processed->conditions);

        return $this->getQueryResult($em, 'single');
    }
}