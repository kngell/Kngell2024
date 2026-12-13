<?php

declare(strict_types=1);
final class TestEntityWithOrderColumn extends Entity
{
    #[EntityFieldId(name: 'id', type: FieldType::INT)]
    private int $id;

    private int $order;      // collision-prone column
    private int $quantity;

    public function getId(): int
    {
        return $this->id;
    }

    public function getOrder(): int
    {
        return $this->order;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }
}