<?php

declare(strict_types=1);

class StockMovementDeleteValidator extends AbstractDeleteValidator
{
    public function __construct(
        private StockMovementModel $model,
    ) {
    }

    public function getEntityKeyfield(): ?string
    {
        return $this->model->getEntityKeyfield();
    }

    protected function getLabel(): string
    {
        return DeletionLabel::STOCK_MOVEMENT->value;
    }

    protected function findRecord(array $id): ?StockMovement
    {
        return $this->model->one([$id['key'] => $id['value']])?->asClass();
    }

    /**
     * @param StockMovement $record
     *
     * @return string
     */
    protected function resolveDisplayName(Entity $record): string
    {
        return 'Movement id :' . (string) $record->getEntityPrimarykeyValue();
    }

    protected function resolveDisplayImage(Entity $record): ?string
    {
        return null;
    }

    protected function populateMetadata(
        Entity $record,
        DeletionValidatorResult $result,
    ): void {
        $result->setMetadata('title', $this->resolveDisplayName($record));
        $result->setMetadata('page_target', '');
    }

    protected function checkBusinessRules(
        array $id,
        Entity $record,
        DeletionValidatorResult $result,
    ): void {
        // No stock-event specific business rules yet; add warnings if needed.
        if (method_exists($record, 'getIsActive') && $record->getIsActive()) {
            $result->addWarning(
                'This Stock Event is currently active.',
            );
        }
    }
}