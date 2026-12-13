<?php

declare(strict_types=1);

class StockItemEventModel extends Model
{
    /**
     * SUM(stock_item_event.quantity) over a filtered set.
     *
     * Used by the projection service to determine how many units of a
     * movement have already been depleted (partial-pick replay guard).
     */
    public function sumQuantity(array $conditions = []): int
    {
        $params = array_merge($conditions, [
            'columns' => ['COALESCE(SUM(quantity), 0) AS total'],
        ]);
        $result = $this->one($params);

        if (!$result->exists()) {
            return 0;
        }

        return (int) $result->asArray()['total'];
    }
}