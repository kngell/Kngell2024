<?php

declare(strict_types=1);

use Psr\Log\LoggerInterface;

/**
 * @extends AbstractCollectionEntityService<StockLevel>
 *
 * Fetches N stock levels by tuple-key locator:
 *   "stockLevels:" . base64_encode(json_encode($tupleKeys))
 *
 * Returns StockLevelResponse[] — one per stock level row. Service work ends
 * at fetch + respond. Aggregation is a consumer concern (StockLevelCalculator).
 */
final class StockLevelService extends AbstractCollectionEntityService
{
    public function __construct(
        private readonly StockLevelModel $model,
        EntityCacheFactory $factory,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct(
            $factory->create(EntityKey::STOCK_LEVEL),
            $logger,
        );
    }

    /**
     * @param string[] $tupleKeys  Format: "productId:variantId:warehouseId"
     *
     * @return StockLevelResponse[]
     */
    public function getForTuples(array $tupleKeys): array
    {
        if ($tupleKeys === []) {
            return [];
        }

        $tupleKeys = array_values(array_unique($tupleKeys));
        $locator = 'stockLevels:' . base64_encode((string) json_encode($tupleKeys));

        $responses = $this->get($locator);

        return array_values(array_filter(
            $responses,
            fn ($r) => $r instanceof StockLevelResponse,
        ));
    }

    #[Override]
    public function getDefaultResponse(): array
    {
        return [];
    }

    #[Override]
    protected function fetchEntitiesFromDbForPage(string $locator): array
    {
        $tupleKeys = $this->decodeLocator($locator);
        if ($tupleKeys === []) {
            return [];
        }

        $conditions = $this->buildConditions($tupleKeys);
        // dd($conditions);
        $result = $this->model->all($conditions);

        return $result->isSuccess() ? ($result->asClass() ?? []) : [];
    }

    #[Override]
    protected function fetchEntitiesFromDbByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $result = $this->model->all(['id', 'IN', $ids]);
        return $result->isSuccess() ? ($result->asClass() ?? []) : [];
    }

    #[Override]
    protected function buildResponses(array $entities): array
    {
        return array_map(
            fn (StockLevel $level) => new StockLevelResponse(
                image: [],
                stockLevel: $level,
                isDefault: false,
            ),
            $entities,
        );
    }

    // ─── Locator ────────────────────────────────────────────────

    private function decodeLocator(string $locator): array
    {
        if (!str_starts_with($locator, 'stockLevels:')) {
            return [];
        }
        $encoded = substr($locator, strlen('stockLevels:'));
        $json = base64_decode($encoded, true);
        if ($json === false) {
            return [];
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    // ─── Conditions ─────────────────────────────────────────────

    private function buildConditions(array $tupleKeys): array
    {
        $first = true;
        $conditions = [];
        foreach ($tupleKeys as $tupleKey) {
            if (!$first) {
                $conditions[] = 'OR';
            }
            $first = false;

            $conditions[] = '(';
            foreach ($this->tupleToConditions($tupleKey) as $piece) {
                $conditions[] = $piece;
            }
            $conditions[] = ')';
        }

        return $conditions;
    }

    private function tupleToConditions(string $tupleKey): array
    {
        [$productId, $variantId, $warehouseId] = explode(':', $tupleKey);

        $conditions = [
            'product_id', (int) $productId,
            'AND',
            'warehouse_id', (int) $warehouseId,
        ];

        if ($variantId === '') {
            $conditions[] = 'AND';
            $conditions[] = 'variant_id IS NULL';
        } else {
            $conditions[] = 'AND';
            $conditions[] = 'variant_id';
            $conditions[] = (int) $variantId;
        }

        return $conditions;
    }
}