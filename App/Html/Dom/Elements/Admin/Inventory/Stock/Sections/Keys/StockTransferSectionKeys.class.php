<?php

declare(strict_types=1);

enum StockTransferSectionKeys: string
{
    case HEADER = 'Transfer Header';
    case MOVEMENTS = 'Movements';
    case MEDIA = 'Media';
}