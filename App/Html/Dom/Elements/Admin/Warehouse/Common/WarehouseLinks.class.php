<?php

declare(strict_types=1);

enum WarehouseLinks: string
{
    use EntityLinksTrait;

    public static function entityKey(): EntityKey
    {
        return EntityKey::WAREHOUSE;
    }

    case ADD = '/admin/' . EntityKey::WAREHOUSE->value . '-page/add';
    case EDIT = '/admin/' . EntityKey::WAREHOUSE->value . '-page/{id}/edit';
    case SAVE = '/admin/' . EntityKey::WAREHOUSE->value . '-save/index';
    case SHOW = '/admin/' . EntityKey::WAREHOUSE->value . '-page/{id}/show';
    case DELETE = '/admin/' . EntityKey::WAREHOUSE->value . '-delete/delete';
    case LIST = '/admin/' . EntityKey::WAREHOUSE->value . '-list/index';
    case CONFIRM_DELETION = '/admin/' . EntityKey::WAREHOUSE->value . '-confirm-deletion/confirm';
    case CANCEL_DELETION = '/admin/' . EntityKey::WAREHOUSE->value . '-confirm-deletion/cancel';
}