<?php

declare(strict_types=1);

enum WarehouseSections: string
{
    case BASIC_INFO = 'basic information';
    case ADDRESS = 'address';
    case SETTINGS = 'settings';
}