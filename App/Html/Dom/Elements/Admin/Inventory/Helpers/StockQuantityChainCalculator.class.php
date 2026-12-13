<?php

declare(strict_types=1);

/**
 * Computes the per-row stock chain for the movements of a single event.
 *
 * Chain anchored to current stock level:
 *   starting_balance = current_level − total_delta_for_tuple
 *
 * Per-row walk:
 *   before_i = after_{i-1}
 *   after_i  = before_i + signedDelta(movement_i)
 *
 * Grouping (tuple key): product_id : variant_id : warehouse_id
 *
 * Group order (industry standard):
 *   - by first movement's created_at ASC
 *   - tie-break: numeric product_id ASC, then variant_id ASC, then warehouse_id ASC
 *
 * Within group: reverse-chronological (created_at DESC, id DESC).
 * Position `#` per-tuple: N at top, 1 at bottom.
 *
 * Pure: no DB, no side effects.
 */
final class StockQuantityChainCalculator
{
    /**
     * @param StockMovementShow[]  $movements
     * @param StockLevelResponse[] $levelResponses
     *
     * @return array<int, array{
     *     movement: StockMovementShow,
     *     before: int,
     *     after: int,
     *     position: int,
     *     tupleKey: string,
     * }>
     */
    public static function compute(array $movements, array $levelResponses): array
    {
        $quantityByTuple = StockLevelCalculator::toQuantityMap($levelResponses);
        $groups = self::groupByTuple($movements);

        if ($groups === []) {
            return [];
        }

        uasort($groups, [self::class, 'compareGroups']);

        $result = [];

        foreach ($groups as $group) {
            $sorted = $group['movements'];
            usort(
                $sorted,
                static fn (StockMovementShow $a, StockMovementShow $b): int =>
                ($a->getCreatedAt() <=> $b->getCreatedAt())
                ?: ((int) $a->getId() <=> (int) $b->getId()),
            );

            $first = $sorted[0];
            $currentLevel = $quantityByTuple[$group['tuple_key']] ?? 0;

            $totalDelta = 0;
            foreach ($sorted as $m) {
                $totalDelta += StockLevelCalculator::signedDelta(
                    $m->getMovementType(),
                    (int) $m->getQuantity(),
                );
            }

            $running = $currentLevel - $totalDelta;
            $position = 1;
            $groupRows = [];

            foreach ($sorted as $m) {
                $delta = StockLevelCalculator::signedDelta(
                    $m->getMovementType(),
                    (int) $m->getQuantity(),
                );
                $before = $running;
                $after = $running + $delta;

                $groupRows[] = [
                    'movement' => $m,
                    'before' => $before,
                    'after' => $after,
                    'position' => $position++,
                    'tupleKey' => $group['tuple_key'],
                ];

                $running = $after;
            }

            foreach (array_reverse($groupRows) as $row) {
                $result[] = $row;
            }
        }

        return $result;
    }

    /**
     * @param StockMovementShow[]  $movements
     * @param StockLevelResponse[] $levelResponses
     *
     * @return array<int, array{
     *     product: ProductShow,
     *     variant: ?ProductVariationShow,
     *     before: int,
     *     after: int,
     *     delta: int,
     * }>
     */
    public static function computeImpactSummary(
        array $movements,
        array $levelResponses,
    ): array {
        $quantityByTuple = StockLevelCalculator::toQuantityMap($levelResponses);
        $groups = self::groupByTuple($movements);

        if ($groups === []) {
            return [];
        }

        uasort($groups, [self::class, 'compareGroups']);

        $summary = [];

        foreach ($groups as $group) {
            $first = $group['movements'][0];
            $currentLevel = $quantityByTuple[$group['tuple_key']] ?? 0;

            $totalDelta = 0;
            foreach ($group['movements'] as $m) {
                $totalDelta += StockLevelCalculator::signedDelta(
                    $m->getMovementType(),
                    (int) $m->getQuantity(),
                );
            }

            $summary[] = [
                'product' => $first->getProduct(),
                'variant' => $first->getVariant(),
                'before' => $currentLevel - $totalDelta,
                'after' => $currentLevel,
                'delta' => $totalDelta,
            ];
        }

        return $summary;
    }

    public static function tupleKey(int $productId, ?int $variantId, int $warehouseId): string
    {
        return StockLevelCalculator::tupleKey($productId, $variantId, $warehouseId);
    }

    // ─── Grouping + ordering ────────────────────────────────────

    /**
     * @param StockMovementShow[] $movements
     *
     * @return array<string, array{
     *     movements: StockMovementShow[],
     *     first_created_at: DateTimeImmutable,
     *     tuple_key: string,
     *     sort_product_id: int,
     *     sort_variant_id: int,
     *     sort_warehouse_id: int,
     * }>
     */
    private static function groupByTuple(array $movements): array
    {
        $groups = [];

        foreach ($movements as $m) {
            $productId = $m->getProduct()->getId();
            $variantId = $m->getVariant()?->getId();
            $warehouseId = $m->getWarehouse()->getId();

            $key = StockLevelCalculator::tupleKey($productId, $variantId, $warehouseId);

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'movements' => [],
                    'first_created_at' => $m->getCreatedAt(),
                    'tuple_key' => $key,
                    'sort_product_id' => (int) $productId,
                    'sort_variant_id' => (int) ($variantId ?? 0),
                    'sort_warehouse_id' => (int) $warehouseId,
                ];
            }

            $groups[$key]['movements'][] = $m;

            if ($m->getCreatedAt() < $groups[$key]['first_created_at']) {
                $groups[$key]['first_created_at'] = $m->getCreatedAt();
            }
        }

        return $groups;
    }

    /**
     * Industry-standard group order:
     *   1. first_created_at ASC (first product added to receipt first)
     *   2. product_id ASC
     *   3. variant_id ASC
     *   4. warehouse_id ASC
     */
    private static function compareGroups(array $a, array $b): int
    {
        return ($a['first_created_at'] <=> $b['first_created_at'])
            ?: ($a['sort_product_id'] <=> $b['sort_product_id'])
            ?: ($a['sort_variant_id'] <=> $b['sort_variant_id'])
            ?: ($a['sort_warehouse_id'] <=> $b['sort_warehouse_id']);
    }
}