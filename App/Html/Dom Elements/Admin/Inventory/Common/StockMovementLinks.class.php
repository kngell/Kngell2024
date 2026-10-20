<?php

declare(strict_types=1);

enum StockMovementLinks: string
{
    use EntityLinksTrait;

    public static function entityKey(): EntityKey
    {
        return EntityKey::STOCK_MOVEMENT;
    }

    public static function getEntityKey(): string
    {
        // Route uses hyphen while EntityKey uses underscore
        return 'stock-movement';
    }

    // Route slug uses hyphen (stock-movement) while EntityKey is stock_movement;
    // keep hyphen for BC but still derive from EntityKey.
    case ADD = '/admin/stock-movement-page/add';
    case EDIT = '/admin/stock-movement-page/{id}/edit';
    case SAVE = '/admin/stock-movement-save/index';
    case SHOW = '/admin/stock-movement-page/{id}/show';
    case DELETE = '/admin/stock-movement-delete/delete';
    case LIST = '/admin/stock-movement-list/index';
    case CONFIRM_DELETION = '/admin/stock-movement-confirm-deletion/confirm';
    case CANCEL_DELETION = '/admin/stock-movement-confirm-deletion/cancel';
}