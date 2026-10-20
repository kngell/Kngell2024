<?php

declare(strict_types=1);

final class SyncStockReceiptSubtypeListener extends AbstractSyncStockEventSubtypeListener
{
    protected function variant(): StockEventType
    {
        return StockEventType::RECEIPT;
    }

    protected function buildSubtypeData(int $eventId, array $formData, Model $modelObj): array
    {
        $receiptData = [
            'stock_event_id' => $eventId,
            'quality_status' => ($formData['quality_status'] ?? '') ?: StockQualityStatus::PENDING->value,
            'quality_notes' => !empty($formData['quality_notes']) ? $formData['quality_notes'] : null,
            'inspection_date' => !empty($formData['inspection_date']) ? $formData['inspection_date'] : null,
        ];

        $receiptId = !empty($formData['st_receipt_id'])
            ? $modelObj->deobsfuscated('st_receipt_id', $formData['st_receipt_id'])
            : null;

        if ($receiptId !== null) {
            $receiptData['st_receipt_id'] = $receiptId;
        }

        return $receiptData;
    }
}