<?php

declare(strict_types=1);

final class ModelRawSql implements ModelStrategyInterface
{
    public function execute(EntityManagerInterface $em, Entity $entity, mixed $params): QueryResult
    {
        $sql = is_array($params) ? (string) ($params['sql'] ?? '') : (string) $params;
        $mode = is_array($params) ? (string) ($params['mode'] ?? 'all') : 'all';

        if (trim($sql) === '') {
            throw new InvalidArgumentException('Raw SQL query cannot be empty');
        }

        $queryBuilder = $em->createQueryBuilder();
        if (!method_exists($queryBuilder, 'raw')) {
            throw new DataAccessLayerException('QueryBuilder does not support raw() SQL');
        }

        $rawQuery = $queryBuilder->raw($sql);
        $result = $rawQuery->execute();

        return $result->setOperation($mode);
    }
}