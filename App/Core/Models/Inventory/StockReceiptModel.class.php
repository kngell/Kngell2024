<?php

declare(strict_types=1);
class StockReceiptModel extends Model
{
    public function getStockReceipt(int $eventId): StockReceipt
    {
        $result = $this->one(
            ['stock_event_id', '=', $eventId],
        );
        if ($result->isEmpty()) {
            return $this->entity;
        }
        return $result->asClass();
    }
}