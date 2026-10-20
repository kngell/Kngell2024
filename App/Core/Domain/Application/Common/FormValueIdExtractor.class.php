<?php

declare(strict_types=1);

use Ramsey\Uuid\UuidInterface;

final class FormValueIdExtractor implements FormValueIdExtractorInterface
{
    /**
     * Keys checked in order against array form values.
     * Extend here when new key variants appear.
     *
     * @var list<string>
     */
    private const ARRAY_KEYS = ['public_id', 'id', 'pdt_id', 'user_id', 'cat_id'];

    public function __construct(
        private readonly IdValueNormalizer $idNormalizer,
    ) {
    }

    public function extract(array|object $formValues, ?string $explicitId = null): null|string|int
    {
        if ($explicitId !== null) {
            return $explicitId;
        }

        if ($formValues instanceof Entity) {
            return $this->fromEntity($formValues);
        }

        if (is_array($formValues)) {
            return $this->fromArray($formValues);
        }

        return null;
    }

    private function fromEntity(Entity $entity): null|string|int
    {
        $id = $entity->getEntityPrimarykeyValue();

        if ($id instanceof UuidInterface) {
            return $id->toString();
        }

        // Entity knows how to deobfuscate its own key; null means "not set".
        $resolved = $entity->deobsfuscated($entity->getEntityKeyProperty(), $id);

        return $this->idNormalizer->normalize($resolved);
    }

    private function fromArray(array $values): null|string|int
    {
        foreach (self::ARRAY_KEYS as $key) {
            if (!isset($values[$key]) || $values[$key] === '') {
                continue;
            }

            return $this->idNormalizer->normalize($values[$key]);
        }

        return null;
    }
}