<?php

declare(strict_types=1);

enum MessageType: string
{
    case SUCCESS = 'success';
    case ERROR = 'error';      // was DANGER — renamed
    case WARNING = 'warning';
    case INFO = 'info';
}
