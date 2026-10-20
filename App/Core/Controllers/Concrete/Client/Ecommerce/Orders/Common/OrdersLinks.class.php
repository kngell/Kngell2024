<?php

declare(strict_types=1);

enum OrdersLinks: string
{
    use EntityLinksTrait;

    case ADD = 'add';
    case EDIT = 'edit';
    case SAVE = 'save';
    case SHOW = 'show';
    case DELETE = 'delete';
    case LIST = 'list';
    case CONFIRM_DELETION = 'confirm_deletion';
    case CANCEL_DELETION = 'cancel_deletion';
}