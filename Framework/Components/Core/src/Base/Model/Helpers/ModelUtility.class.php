<?php

declare(strict_types=1);

class ModelUtility implements ModelUtilityInterface
{
    private readonly ClockInterface $clock;

    public function __construct(
    ) {
        $this->clock = new SystemClock();
    }

    public function normalizeData(mixed $data, Entity $prototype, mixed $returning = null): ModelOperationPayload
    {
        return ModelOperationPayload::create($data, $prototype, $returning);
    }

    public function processConditions(Entity $defaultEntity, mixed $params): ProcessedConditions
    {
        if (is_array($params) && $params === [] && $defaultEntity->entityKeyIsInitialzed()) {
            return new ProcessedConditions(
                $defaultEntity,
                [$defaultEntity->getEntityKeyField() => $defaultEntity->getEntityPrimarykeyValue()],
            );
        }

        return ProcessedConditions::fromParams($defaultEntity, $params);
    }

    public function updateTimestamps(Entity|array|CollectionInterface $entity, ?DateTimeImmutable $at = null): void
    {
        // Keep your existing logic
        if ($entity instanceof TimestampableInterface) {
            if (method_exists($entity, 'touchTimestamps')) {
                $entity->touchTimestamps($at);
            }
            return;
        }

        foreach ($entity as $item) {
            if ($item instanceof TimestampableInterface) {
                $item->touchTimestamps();
            }
        }
    }

    /**
     * The write-path entry point. Extracts returning from $params,
     * normalizes it, builds the payload, returns the rest as conditions.
     *
     * @return array{0: ModelOperationPayload, 1: array}
     */
    public function prepareSave(mixed $data, Entity $prototype, array $params): array
    {
        $returning = $this->normalizeReturning($params['returning'] ?? null);
        unset($params['returning']);

        $payload = ModelOperationPayload::create($data, $prototype, $returning, $params);

        return [$payload, $params];
    }

    public function now(): DateTimeImmutable
    {
        return $this->clock->now();
    }

    private function normalizeReturning(mixed $returning): array
    {
        return match (true) {
            $returning === null => [],
            $returning === true => ['*'],
            $returning === false => [],
            is_string($returning) => [$returning],   // 'id' shorthand
            is_array($returning) && ArrayUtils::isStringList($returning) => array_values($returning),
            default => throw new InvalidArgumentException(
                'returning must be true, a column name, or a non-empty list of columns',
            ),
        };
    }
}