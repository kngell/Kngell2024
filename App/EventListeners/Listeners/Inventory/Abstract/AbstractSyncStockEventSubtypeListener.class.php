<?php

declare(strict_types=1);

abstract class AbstractSyncStockEventSubtypeListener implements EventListenerInterface
{
    public function __construct(
        private StockEventSubtypeModelFactory $modelFactory,
    ) {
    }

    public function handle(EventInterface $event): ?object
    {
        $dto = $event->getData();
        $variant = $dto->getContextValue('variant');

        if (!$variant instanceof StockEventType || $variant !== $this->variant()) {
            return null;
        }

        $eventId = (int) ($dto->getEntityId() ?? 0);
        if ($eventId <= 0) {
            throw new InvalidArgumentException(sprintf(
                '%s requires a valid stock_event_id.',
                static::class,
            ));
        }

        $formData = $dto->getFormData();
        $modelObj = $this->modelFactory->createForType($variant);

        return $modelObj->save(
            $this->buildSubtypeData($eventId, $formData, $modelObj),
        );
    }

    abstract protected function variant(): StockEventType;

    abstract protected function buildSubtypeData(
        int $eventId,
        array $formData,
        Model $modelObj,
    ): array;
}