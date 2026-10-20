<?php

declare(strict_types=1);

/**
 * How one or more ChannelKind values compose for a single emission.
 *
 * ChannelStrategy answers: "how many channels, and how are they selected?"
 * It does NOT answer: "which transport?" — that is ChannelKind's job.
 *
 * The two axes are intentionally orthogonal:
 *   - SINGLE: one kind (from the payload, or the default)
 *   - DUAL:   two kinds, always INLINE_FLASH + TOAST
 *   - AUTO:   client inspects the DOM to pick one kind
 *   - SILENT: no kind renders; the payload is logged only
 */
enum ChannelStrategy: string
{
    /**
     * Whether this strategy produces more than one transport.
     * Used by the client reconciler to decide fan-out.
     */
    public function isMultiChannel(): bool
    {
        return $this === self::DUAL;
    }

    /**
     * Whether this strategy defers transport selection to the client.
     * Only AUTO does — every other strategy is fully server-decided.
     */
    public function isClientResolved(): bool
    {
        return $this === self::AUTO;
    }

    /**
     * Whether this strategy suppresses rendering entirely.
     */
    public function isSilent(): bool
    {
        return $this === self::SILENT;
    }
    case SINGLE = 'single';
    case DUAL = 'dual';
    case AUTO = 'auto';
    case SILENT = 'silent';
}
