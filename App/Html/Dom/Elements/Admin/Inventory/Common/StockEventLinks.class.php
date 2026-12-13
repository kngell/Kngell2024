<?php

declare(strict_types=1);

enum StockEventLinks: string
{
    use EntityLinksTrait;

    public static function entityKey(): EntityKey
    {
        return EntityKey::STOCK_EVENT;
    }

    // ─── Variant-aware URL builders ─────────────────────────────
    // The trait's getAddUrl()/getEditUrl()/etc. produce entity-level
    // URLs (e.g. /admin/stock_event-page/add). We append the variant
    // as a trailing path segment to match the {type} route patterns.

    public static function getAddUrlFor(StockEventType $type): string
    {
        return self::getAddUrl() . '/' . urlencode($type->value);
    }

    public static function getEditUrlFor(StockEventType $type, int|string $id): string
    {
        return self::getEditUrl($id) . '/' . urlencode($type->value);
    }

    public static function getListUrlFor(StockEventType $type): string
    {
        return self::getListUrl() . '/' . urlencode($type->value);
    }

    public static function getSaveUrlFor(StockEventType $type): string
    {
        return self::getSaveUrl() . '/' . urlencode($type->value);
    }

    case ADD = 'add';
    case EDIT = 'edit';
    case SAVE = 'save';
    case SHOW = 'show';
    case DELETE = 'delete';
    case LIST = 'list';
    case CONFIRM_DELETION = 'confirm_deletion';
    case CANCEL_DELETION = 'cancel_deletion';
}