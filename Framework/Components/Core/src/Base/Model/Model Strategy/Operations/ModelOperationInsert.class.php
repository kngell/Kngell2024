<?php

declare(strict_types=1);

class ModelOperationInsert extends AbstractModelBaseOperations
{
    public function execute(EntityManagerInterface $em, Entity $prototype, mixed $data): QueryResult
    {
        if (!$data instanceof ModelOperationPayload) {
            throw new DataAccessLayerException(
                'ModelOperationInsert requires a ModelOperationPayload; use Model::save() or Model::insert().',
            );
        }
        $payload = $data;
        $returning = $payload->getReturning();

        if ($payload->isCollection()) {
            $items = $payload->getInserts();
            if ($items === []) {
                return $this->getQueryResult($em, true, 'No inserts in collection.');
            }

            $collection = new Collection();
            foreach ($items as $item) {
                if (!$item instanceof Entity) {
                    throw new DataAccessLayerException('Collection items must be Entity instances.');
                }
                $this->utils->updateTimestamps($item);
                $collection->add($item);
            }
            $data = $collection;
        } else {
            $entity = $payload->getData();
            if (!$entity instanceof Entity) {
                throw new DataAccessLayerException('Single insert requires an Entity payload.');
            }
            $this->utils->updateTimestamps($entity);
            $data = $entity;
        }

        $em->setEntity($data)->getRepository($prototype)->create($returning);
        return $this->getQueryResult($em);
    }
}