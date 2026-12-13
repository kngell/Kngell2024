<?php

declare(strict_types=1);

/**
 * Turns the raw `movements[*]` payload from a form submission into typed rows
 * the classifier and delta calculator can work with.
 *
 * Responsibilities:
 *   - Resolve obfuscated / numeric ids for product, variant, and movement.
 *   - Drop rows without a valid product or with a non-positive quantity
 *     (empty draft rows and malformed rows).
 *   - Coerce quantity to int and default item_condition to "new".
 */
final class StockMovementRowNormalizer
{
    public function __construct(
        private readonly IdValueNormalizer $idNormalizer,
    ) {
    }

    /**
     * @param  array<int|string, mixed> $raw
     *
     * @return array<int, array{id:?int, product_id:int, variant_id:?int, quantity:int, item_condition:string}>
     */
    public function normalize(array $raw): array
    {
        $lines = [];

        foreach ($raw as $line) {
            if (!is_array($line)) {
                continue;
            }

            $productId = $this->idNormalizer->normalizeToInt($line['product_id'] ?? null);
            $quantity = (int) ($line['quantity'] ?? 0);

            if ($productId === null || $quantity <= 0) {
                $this->logDroppedRow($line);
                continue;
            }

            $lines[] = [
                'id' => $this->idNormalizer->normalizeToInt($line['id'] ?? null),
                'product_id' => $productId,
                'variant_id' => $this->idNormalizer->normalizeToInt($line['variant_id'] ?? null),
                'quantity' => $quantity,
                'item_condition' => $this->normalizeItemCondition($line['item_condition'] ?? null),
            ];
        }

        return $lines;
    }

    private function normalizeItemCondition(mixed $raw): string
    {
        if ($raw === null || $raw === '') {
            return StockItemCondition::NEW->value;
        }

        // Accept case-insensitive input: 'new', 'New', 'NEW' → 'New'.
        $canonical = ucfirst(strtolower((string) $raw));

        $condition = StockItemCondition::tryFrom($canonical);

        if ($condition === null) {
            throw new InvalidArgumentException(sprintf(
                'Invalid item_condition "%s"; expected one of: %s.',
                (string) $raw,
                implode(', ', array_column(StockItemCondition::cases(), 'value')),
            ));
        }

        return $condition->value;
    }

    /**
     * Log when a row that *looked* like a real row (had an id) is dropped.
     * Silent for genuinely empty draft rows — those are the expected case.
     *
     * @param array<string, mixed> $line
     */
    private function logDroppedRow(array $line): void
    {
        if (empty($line['id'])) {
            return;
        }

        error_log(sprintf(
            'StockMovementRowNormalizer: dropped row id=%s product_id=%s quantity=%s',
            (string) ($line['id'] ?? 'null'),
            (string) ($line['product_id'] ?? 'null'),
            (string) ($line['quantity'] ?? 'null'),
        ));
    }
}