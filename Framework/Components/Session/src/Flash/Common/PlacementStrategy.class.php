<?php

declare(strict_types=1);

/**
 * Where an inline-style feedback container is anchored in the DOM.
 *
 * Only meaningful when the resolved ChannelKind requires placement
 * (see ChannelKind::requiresPlacement()). For toast, silent, and queued
 * kinds, this value is ignored by the client reconciler.
 *
 * Wire values are lowercase-kebab to match ChannelKind.
 */
enum PlacementStrategy: string
{
    /**
     * Whether this placement reuses an existing container rather than
     * creating a new one. ADOPT is the only reuse strategy.
     */
    public function reusesExisting(): bool
    {
        return $this === self::ADOPT;
    }
    case BEFORE_FORM = 'before-form';
    case BEFORE_TABLE = 'before-table';
    case PAGE_TOP = 'page-top';
    case ADOPT = 'adopt-existing';
}
