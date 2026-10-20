<?php

declare(strict_types=1);

final class StockLevelCalculator
{
    /**
     * Signed delta based on movement type.
     * - Always-increase types ignore sign of input (use abs).
     * - Always-decrease types force negative.
     * - Sign-dependent types preserve the caller's sign.
     */
    public static function signedDelta(MovementType $type, int $quantity): int
    {
        return match (true) {
            $type->isAlwaysIncrease() => abs($quantity),
            $type->isAlwaysDecrease() => -abs($quantity),
            default => $quantity,
        };
    }

    /**
     * Compute the next state of a stock level given a delta.
     * Throws if the result would be negative.
     *
     * @return array{previous:int, new:int, delta:int}
     */
    public static function applyDelta(int $previous, int $delta): array
    {
        $new = $previous + $delta;

        if ($new < 0) {
            throw new RuntimeException(sprintf(
                'Stock level would go negative: %d + %d = %d',
                $previous,
                $delta,
                $new,
            ));
        }

        return ['previous' => $previous, 'new' => $new, 'delta' => $delta];
    }

    /**
     * Recompute available = quantity - reserved, clamped at 0.
     */
    public static function availableQuantity(int $quantity, int $reserved): int
    {
        return max(0, $quantity - $reserved);
    }

    /**
     * Recompute the stock level status from the current quantities.
     */
    public static function status(
        int $quantity,
        int $available,
        int $lowStockThreshold,
    ): StockLevelStatus {
        return match (true) {
            $quantity <= 0 => StockLevelStatus::OUT_OF_STOCK,
            $available <= $lowStockThreshold => StockLevelStatus::LOW_STOCK,
            default => StockLevelStatus::IN_STOCK,
        };
    }
}