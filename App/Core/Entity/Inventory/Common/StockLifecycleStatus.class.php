<?php

declare(strict_types=1);

/**
 * The lifecycle status of a single physical stock item (a "lot" / "batch")
 * as it moves through the company's custody.
 *
 * Every stock item is created in RECEIVED the moment a receipt event is
 * posted. It then advances through a well-defined set of transitions,
 * each of which is recorded as a StockItemLifecycleEvent, until it reaches
 * a terminal state (DEPLETED).
 *
 * This is NOT:
 *   - the document status of a stock event  → StockEventStatus
 *   - the QC verdict on a receipt           → StockQualityStatus
 *   - the reorder signal for a SKU          → StockLevelStatus
 *
 * The canonical transition graph lives in StockItemLifecycleTransition.
 * The historical record of each transition lives in stock_item_lifecycle_events.
 */
enum StockLifecycleStatus: string
{
    use EnumOptionsTrait;

    public function getLabel(): string
    {
        return match ($this) {
            self::RECEIVED => 'Received — awaiting inspection',
            self::QUARANTINED => 'Quarantined — on hold',
            self::AVAILABLE => 'Available — released to stock',
            self::REJECTED => 'Rejected — not releasable',
            self::DEPLETED => 'Depleted — left inventory',
        };
    }

    public function getBadgeVariant(): string
    {
        return match ($this) {
            self::RECEIVED => 'warning',
            self::QUARANTINED => 'warning',
            self::AVAILABLE => 'success',
            self::REJECTED => 'danger',
            self::DEPLETED => 'neutral',
        };
    }

    /**
     * Whether stock in this state counts as "on hand" for inventory
     * reporting (physical presence) — separate from "releasable".
     */
    public function isOnHand(): bool
    {
        return in_array($this, [
            self::RECEIVED,
            self::QUARANTINED,
            self::AVAILABLE,
            self::REJECTED,
        ], true);
    }

    /**
     * Whether stock in this state can be sold, consumed, or transferred.
     * This is THE gate every downstream consumer should check.
     */
    public function isReleasable(): bool
    {
        return $this === self::AVAILABLE;
    }

    /**
     * Whether this state is terminal (no further transitions permitted).
     */
    public function isTerminal(): bool
    {
        return $this === self::DEPLETED;
    }

    #[Override]
    public static function getAllValues(): array
    {
        return self::values();
    }

    /**
     * RECEIVED — physically registered, not yet inspected.
     * Stock is on-hand but NOT available for sale/consumption.
     * Entered at:  creation of the stock item (receipt event posted).
     */
    case RECEIVED = 'received';

    /**
     * QUARANTINED — inspection in progress or failed partially.
     * Stock is on-hand but held back pending a decision.
     * Entered at:  QC verdict = pending | partial.
     */
    case QUARANTINED = 'quarantined';

    /**
     * AVAILABLE — passed inspection (or no inspection required).
     * Stock is on-hand AND releasable to sale/consumption/transfer.
     * Entered at:  QC verdict = passed, or QC bypassed.
     */
    case AVAILABLE = 'available';

    /**
     * REJECTED — failed inspection.
     * Stock is on-hand but must not be released; awaiting return/disposal.
     * Entered at:  QC verdict = failed.
     */
    case REJECTED = 'rejected';

    /**
     * DEPLETED — left inventory via a sale, write-off, transfer, or disposal.
     * Kept for history; quantity may still be > 0 in edge cases
     * (e.g. partial write-off) so this is a state, not a quantity.
     * Entered at:  outbound event posted / disposal confirmed.
     * Terminal — no transitions out.
     */
    case DEPLETED = 'depleted';
}