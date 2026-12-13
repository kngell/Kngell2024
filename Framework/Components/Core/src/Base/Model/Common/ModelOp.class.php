<?php

declare(strict_types=1);

enum ModelOp: string
{
    case INSERT = 'insert';
    case UPDATE = 'update';
    case SOFTDELETE = 'soft_delete';
    case DELETE = 'delete';
    case RESTORE = 'restore';
}