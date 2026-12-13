<?php

declare(strict_types=1);

enum StockInSectionKeys: string
{
    case HEADER = 'Receive Header';
    case MOVEMENTS = 'Movements';
    case QUALITY = 'Quality Inspection';
    case ADDITIONAL = 'Additional Information';
    case MEDIA = 'Media';
}