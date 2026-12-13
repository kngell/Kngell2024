<?php

declare(strict_types=1);
final class ProcessedConditions
{
    public function __construct(
        public readonly Entity $entity,
        public readonly array $conditions,
        public readonly ?string $deleteOption = null,
        public readonly ?DateTimeImmutable $archivedAt = null,
    ) {
    }

    public static function fromPayload(Entity $entity, ModelOperationPayload $payload): self
    {
        return new self(
            $entity,
            $payload->getConditionsWithPk(),
            $payload->getDeleteOption(),
            $payload->getArchivedAt(),
        );
    }

    public static function fromQueryPayload(Entity $entity, ModelQueryPayload $payload): self
    {
        $conditions = $payload->getConditions();
        $orderBy = $payload->getOrderBy();
        if ($orderBy !== []) {
            $conditions['ORDER BY'] = $orderBy;
        }

        return new self(
            $entity,
            $conditions,
            $payload->getDeleteOption(),
            $payload->getArchivedAt(),
        );
    }

    public static function fromParams(Entity $entity, mixed $params): self
    {
        if ($params instanceof Entity) {
            return new self($params, []);
        }

        if (is_string($params) || is_int($params)) {
            $keyField = $entity->getEntityKeyField() ?? 'id';
            return new self($entity, [$keyField => $params]);
        }

        if (!is_array($params)) {
            return new self($entity, []);
        }

        $normalizer = new ModelConditionNormalizer($entity);
        $normalized = $normalizer->normalize($params);

        return new self(
            $entity,
            $normalized['conditions'],
            $normalizer->extractDeleteOption($normalized['modifiers']),
            $normalizer->extractArchivedAt($normalized['modifiers']),
        );
    }
}
