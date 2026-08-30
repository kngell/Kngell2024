<?php

declare(strict_types=1);

enum GlobalKeys: string
{
    case TOKEN_MISMATCH = 'token_mismatch';
    case WEBPATH_PREFIX = 'web_path__';
    case CSRF_TOKEN_LENGTH = '8';
    case ORDER_ID = 'order_id';
}
