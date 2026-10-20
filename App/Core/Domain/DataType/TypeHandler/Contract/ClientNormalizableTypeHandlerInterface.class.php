<?php

declare(strict_types=1);

/**
 * Opt-in extension for handlers that can encode entity values for the
 * client side (forms, API payloads, view models).
 *
 * Kept separate from TypeHandlerInterface so existing handlers that only
 * support the DB/entity directions don't need to implement it.
 */
interface ClientNormalizableTypeHandlerInterface extends TypeHandlerInterface
{
    /**
     * Entity → client/API/view.
     *
     * Opposite of normalizeForEntity(): takes the raw entity value
     * (e.g. int 40) and returns the outward representation
     * (e.g. "hash:x75lxbEgdm").
     */
    public function normalizeForClient(
        mixed $value,
        ReflectionProperty $property,
        Entity $entityInstance,
    ): mixed;
}