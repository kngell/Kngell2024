<?php

declare(strict_types=1);

class StockEventShowModel extends Model
{
    public function findShow(int $id): ?StockEventShow
    {
        $result = $this->one(
            [['id', '=', $id]],
            withRelations: true,
        );

        if ($result->isEmpty()) {
            return null;
        }

        /* @var StockEventShow $event */
        return $result->asClass(StockEventShow::class);
    }
}