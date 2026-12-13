<?php

declare(strict_types=1);

trait EntityDisplayTrait
{
    private function getEntityId(Entity $entity): string
    {
        if (method_exists($entity, 'getPublicId')) {
            return $entity->getPublicId()->toString();
        }

        $presenterFactory = $entity->getPresenterFactory();
        $keyProp = $entity->getEntityKeyProperty();
        $rawId = $entity->getEntityPrimarykeyValue();
        $property = $entity->getProperty($keyProp);

        return $presenterFactory->displayValue($rawId, $property);
    }

    private function show(Entity $entity, string $propertyName): mixed
    {
        $presenterFactory = $entity->getPresenterFactory();
        $value = $entity->getFieldValue($propertyName);
        $property = $entity->getProperty($propertyName);

        return $presenterFactory->displayValue($value, $property);
    }

    private function showRelated(Entity $entity, string $relationPath, string $propertyName): mixed
    {
        $parts = explode('.', $relationPath);
        $currentEntity = $entity;

        foreach ($parts as $part) {
            $part = StringUtils::snakeCaseToCamelCase($part);
            if ($currentEntity instanceof Entity && !$currentEntity->isInitialized($part)) {
                return null;
            }
            $getter = 'get' . ucfirst($part);
            if (!method_exists($currentEntity, $getter)) {
                return null;
            }
            $currentEntity = $currentEntity?->$getter();

            if (!$currentEntity instanceof Entity) {
                return $entity->getPresenterFactory()->displayValue($currentEntity);
            }
        }

        if ($currentEntity instanceof Entity) {
            return $this->show($currentEntity, $propertyName);
        }

        return null;
    }
}