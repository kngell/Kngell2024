<?php

declare(strict_types=1);
interface TypeNormalizerInterface
{
    public function normalizeFromDatabaseToEntity(mixed $rawValue, ReflectionProperty $property, Entity $entityInstance): mixed;

    public function normalizeFromClientToEntity(mixed $clientValue, ReflectionProperty $property, Entity $entityInstance): mixed;

    public function normalizeFromEntityToDatabase(mixed $entityValue, ReflectionProperty $property): mixed;

    /**
     * Entity → client/API/view.
     *
     * For properties whose handler implements ClientNormalizableTypeHandlerInterface,
     * this encodes the value (e.g. int id → "hash:xxx"). All other handlers pass through.
     */
    public function normalizeFromEntityToClient(
        mixed $entityValue,
        ReflectionProperty $property,
        Entity $entityInstance,
    ): mixed;

    public function normalizeValuesForDatabase(array $values, object $entity): array;

    public function normalizeValueForDatabase(string $dbFieldName, mixed $rawValue, ?Entity $entity): mixed;

    public function normalizeQueryValuesForDatabase(array $values, array $fieldTypes = []): array;
}