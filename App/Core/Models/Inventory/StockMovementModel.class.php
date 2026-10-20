<?php

declare(strict_types=1);
class StockMovementModel extends AbstractSaveModel
{
    #[Override]
    protected function validateData(array $data): void
    {
        // No-op for now. Row-level rules live in the form validator.
    }

    #[Override]
    protected function generateMissingFields(array $data): array
    {
        if (isset($data['movements']) && is_array($data['movements'])) {
            $data['movements'] = array_values(array_filter(
                $data['movements'],
                fn (array $row): bool => $this->rowHasUserData($row),
            ));
        }
        return $data;
    }

    private function rowHasUserData(array $row): bool
    {
        foreach (['product_id', 'quantity', 'item_condition'] as $key) {
            if (!empty($row[$key])) {
                return true;
            }
        }
        return false;
    }
}