<?php

declare(strict_types=1);

final class StockEventDomainRules
{
    /**
     * Apply cross-field domain rules that YAML validation can't express.
     *
     * Returns a possibly-normalized $formData array. The caller is
     * responsible for persisting the result.
     */
    public function apply(array $formData): array
    {
        return $this
            ->forceDraftIfReceiptHasNoMovements($formData);
    }

    private function forceDraftIfReceiptHasNoMovements(array $formData): array
    {
        $type = $formData['stock_event_type'] ?? null;
        if ($type !== StockEventType::RECEIPT->value) {
            return $formData;
        }

        if ($this->hasRealMovements($formData['movements'] ?? [])) {
            return $formData;
        }

        $formData['event_status'] = StockEventStatus::DRAFT->value;

        return $formData;
    }

    private function hasRealMovements(mixed $movements): bool
    {
        if (!is_array($movements)) {
            return false;
        }

        foreach ($movements as $row) {
            if (is_array($row) && !empty($row['product_id'])) {
                return true;
            }
        }

        return false;
    }
}