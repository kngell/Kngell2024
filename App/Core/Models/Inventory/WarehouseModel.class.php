<?php

declare(strict_types=1);

class WarehouseModel extends Model
{
    // ──────────────────────────────────────────────────────────
    // 1. Query Methods
    // ──────────────────────────────────────────────────────────

    /**
     * @return Warehouse[]
     */
    public function getAllActive(): array
    {
        $conditions = [
            'is_active' => true,
            'ORDER BY' => ['is_primary DESC', 'name ASC'],
        ];
        $all = $this->all($conditions);
        if ($all->exists()) {
            return $all->asClass();
        }
        return [];
    }

    public function getPrimaryWarehouse(): ?Warehouse
    {
        $result = $this->one([
            'is_primary' => true,
            'is_active' => true,
        ]);
        if (!$result->exists()) {
            return null;
        }
        return $result->asClass();
    }

    public function getPrimaryWarehouseId(): int
    {
        $primary = $this->getPrimaryWarehouse();

        if ($primary === null) {
            throw new RuntimeException('No primary warehouse found');
        }

        return $primary->getId();
    }

    public function getByCode(string $code): ?Warehouse
    {
        $result = $this->one(['code' => $code]);

        if (!$result->exists()) {
            return null;
        }

        return $result->asClass();
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $conditions = ['code' => $code];

        if ($excludeId !== null) {
            $conditions = array_merge($conditions, ['id', '<>', $excludeId]);
        }

        return $this->exists($conditions);
    }

    public function unsetPrimaryWarehouse(?int $excludeId = null): void
    {
        $result = $this->all([
            'is_primary' => true,
        ]);

        if (!$result->exists()) {
            return;
        }

        $warehouses = $result->asArray();

        $warehouseData = [];
        foreach ($warehouses as $warehouse) {
            if ($excludeId !== null && $warehouse['id'] === $excludeId) {
                continue;
            }
            $warehouseData[] = [
                'id' => $warehouse['id'],
                'is_primary' => false,
            ];
        }
        $this->update($warehouseData);
    }
}