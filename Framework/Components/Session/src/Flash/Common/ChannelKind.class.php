<?php

declare(strict_types=1);

/**
 * The transport class that renders a feedback message.
 *
 * ChannelKind answers: "what kind of renderer consumes this?"
 * It does NOT answer: "how many renderers, or in what composition?" — that
 * is ChannelStrategy's job.
 *
 * Wire values are lowercase-kebab so they round-trip cleanly to the
 * JS FeedbackService without normalization on the client.
 */
enum ChannelKind: string
{
    /**
     * Whether this kind requires a DOM placement anchor.
     * Only inline-style kinds care about PlacementStrategy.
     */
    public function requiresPlacement(): bool
    {
        return match ($this) {
            self::INLINE_FLASH, self::TABLE_FLASH => true,
            self::TOAST, self::SILENT, self::QUEUED => false,
        };
    }

    /**
     * Whether this kind produces a user-visible message.
     * Silent is the only kind that consumes without rendering.
     */
    public function isVisible(): bool
    {
        return $this !== self::SILENT;
    }
    case INLINE_FLASH = 'inline-flash';
    case TABLE_FLASH = 'table-flash';
    case TOAST = 'toast';
    case SILENT = 'silent';
    case QUEUED = 'queued';
}
