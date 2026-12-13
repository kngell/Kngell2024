<?php

declare(strict_types=1);

enum ImageShape: string
{
    case FLAT = 'flat';
    case WRAPPED = 'wrapped';
    case LIST_OF_FLAT = 'list';
}