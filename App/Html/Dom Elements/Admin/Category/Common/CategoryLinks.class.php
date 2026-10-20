<?php

declare(strict_types=1);

enum CategoryLinks: string
{
    use EntityLinksTrait;

    public static function entityKey(): EntityKey
    {
        return EntityKey::CATEGORY;
    }

    case ADD = '/admin/' . EntityKey::CATEGORY->value . '-page/add';
    case EDIT = '/admin/' . EntityKey::CATEGORY->value . '-page/{id}/edit';
    case SAVE = '/admin/' . EntityKey::CATEGORY->value . '-save/index';
    case SHOW = '/admin/' . EntityKey::CATEGORY->value . '-page/{id}/show';
    case DELETE = '/admin/' . EntityKey::CATEGORY->value . '-delete/delete';
    case LIST = '/admin/' . EntityKey::CATEGORY->value . '-list/index';
    case CONFIRM_DELETION = '/admin/' . EntityKey::CATEGORY->value . '-confirm-deletion/confirm';
    case CANCEL_DELETION = '/admin/' . EntityKey::CATEGORY->value . '-confirm-deletion/cancel';
}