<?php

declare(strict_types=1);

enum ProductLinks: string
{
    use EntityLinksTrait;

    // Override base path if needed
    public static function getBasePath(): string
    {
        return '/admin/admin';
    }

    case ADD = '/admin/admin/product-add';
    case EDIT = '/admin/admin/product-edit';
    case SAVE = '/admin/product-save/index';
    case SHOW = '/admin/admin/product-show';
    case DELETE = '/admin/product-delete/delete';
    case LIST = '/admin/product-list/index';
    case CONFIRM_DELETION = '/admin/product-confirm-deletion/confirm';
    case CANCEL_DELETION = '/admin/product-confirm-deletion/cancel';
}