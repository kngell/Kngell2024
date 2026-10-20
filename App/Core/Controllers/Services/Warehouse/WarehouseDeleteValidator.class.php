<?php

declare(strict_types=1);

class WarehouseDeleteValidator extends AbstractDeleteValidator
{
    public function __construct(
        private WarehouseModel $model,
    ) {
    }

    public function getEntityKeyfield(): ?string
    {
        return $this->model->getEntityKeyfield();
    }

    protected function getLabel(): string
    {
        return DeletionLabel::WAREHOUSE->value;
    }

    protected function findRecord(array $id): ?Warehouse
    {
        return $this->model->one([$id['key'] => $id['value']])?->asClass();
    }

    /** @param Warehouse $record */
    protected function resolveDisplayName(Entity $record): string
    {
        return $record->getName();
    }

    /** @param Warehouse $record */
    protected function resolveDisplayImage(Entity $record): ?string
    {
        return null;
    }

    /**
     * @param Warehouse $record
     * @param DeletionValidatorResult $result
     *
     * @return void
     */
    protected function populateMetadata(
        Entity $record,
        DeletionValidatorResult $result,
    ): void {
        $result->setMetadata('title', $record->getName());
        $result->setMetadata('page_target', '');
    }

    /**
     * @param array $id
     * @param Warehouse $record
     * @param DeletionValidatorResult $result
     *
     * @return void
     */
    protected function checkBusinessRules(
        array $id,
        Entity $record,
        DeletionValidatorResult $result,
    ): void {
        if ($this->isLinkedToActivePage($id)) {
            $result->addWarning(
                'This Warehouse is linked to an active page. '
                . 'The page will display a fallback section.',
            );
        }

        if ($record->getIsActive()) {
            $result->addWarning(
                'This Warehouse is currently active and visible.',
            );
        }
    }

    private function isLinkedToActivePage(array $id): bool
    {
        // TODO: Implement
        return false;
    }
}